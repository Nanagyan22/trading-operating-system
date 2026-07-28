<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the simulator_configurations table.
 *
 * PURPOSE:
 * Stores per-user, per-account configuration parameters that control how
 * the Python SimulatorBroker behaves when paper trading.
 *
 * DATA FLOW:
 * 1. User edits settings via the Laravel UI (this module).
 * 2. Laravel saves the configuration to this table.
 * 3. Python SimulatorBroker reads this table BEFORE executing each simulated trade.
 * 4. Python applies win_rate, latency, and slippage when producing a result.
 *
 * BALANCE RESET FLOW:
 * 1. User clicks "Reset Demo Balance" in the UI.
 * 2. Laravel updates trading_accounts.balance directly.
 * 3. Laravel publishes {"action":"reset_simulator_balance"} to Redis.
 * 4. Python resets its in-memory balance state for that account.
 *
 * KEY DESIGN DECISIONS:
 * - One configuration row per (user_id, trading_account_id) pair.
 * - Only simulator broker accounts should have rows here (enforced at service layer).
 * - Python reads this table directly — column names are part of the Python API contract.
 *   Do NOT rename columns without updating the Python SimulatorBroker.
 *
 * DATA ISOLATION:
 * All reads go through SimulatorRepository with WHERE user_id = auth()->id().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simulator_configurations', function (Blueprint $table): void {

            $table->id();

            // ── Ownership ─────────────────────────────────────────────────────
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete()
                  ->comment('Configuration owner. ALL queries filter by this column.');

            // ── Account Linkage ───────────────────────────────────────────────
            $table->foreignId('trading_account_id')
                  ->constrained('trading_accounts')
                  ->cascadeOnDelete()
                  ->comment('The simulator trading account this config applies to.');

            // ── Win Rate ──────────────────────────────────────────────────────
            // Stored as integer percentage (0–100) for clean UI slider binding.
            // Python converts: win_rate_probability = win_rate_percentage / 100.0
            $table->unsignedTinyInteger('win_rate_percentage')
                  ->default(50)
                  ->comment('Target win rate 0–100%. Python uses this as the probability of a WIN outcome.');

            // ── Latency ───────────────────────────────────────────────────────
            // Simulated order placement latency in milliseconds.
            // Python sleeps this many ms before "placing" the simulated trade.
            // Models real-world broker API response delays.
            $table->unsignedSmallInteger('latency_ms')
                  ->default(0)
                  ->comment('Simulated order placement latency in milliseconds (0–5000). 0 = instant.');

            // ── Slippage ──────────────────────────────────────────────────────
            // Slippage in basis points (1 bps = 0.01%).
            // Applied to the entry price: entry_price ± (entry_price * slippage_bps / 10000).
            // Models real-world price movement between signal and execution.
            $table->unsignedSmallInteger('slippage_bps')
                  ->default(0)
                  ->comment('Simulated price slippage in basis points (0–500). 100 bps = 1%.');

            // ── Variance ──────────────────────────────────────────────────────
            // Adds random variance to the win rate to simulate market unpredictability.
            // If enabled, Python applies ±variance_percentage to the configured win_rate.
            $table->unsignedTinyInteger('variance_percentage')
                  ->default(0)
                  ->comment('Random variance applied to win rate (0–20%). 0 = deterministic outcome.');

            // ── Payout Override ───────────────────────────────────────────────
            // If set, overrides the default broker payout percentage.
            // If null, Python uses realistic asset-specific payout rates.
            $table->unsignedTinyInteger('payout_percentage_override')
                  ->nullable()
                  ->comment('Override broker payout % (50–95). Null = use realistic per-asset rates.');

            // ── Trade Limits ──────────────────────────────────────────────────
            $table->unsignedSmallInteger('max_concurrent_trades')
                  ->default(5)
                  ->comment('Maximum number of simultaneously open simulated trades. 0 = unlimited.');

            $table->decimal('min_stake', 8, 2)
                  ->default(1.00)
                  ->comment('Minimum stake amount for simulated trades.');

            $table->decimal('max_stake', 10, 2)
                  ->default(1000.00)
                  ->comment('Maximum stake amount for simulated trades.');

            // ── State ─────────────────────────────────────────────────────────
            $table->boolean('is_active')
                  ->default(true)
                  ->comment('Whether this configuration is currently applied.');

            $table->boolean('auto_execute_signals')
                  ->default(false)
                  ->comment('If true, Python auto-executes signals without waiting for user confirmation.');

            // ── Audit ─────────────────────────────────────────────────────────
            $table->timestamp('last_reset_at')
                  ->nullable()
                  ->comment('When the demo balance was last reset by the user.');

            $table->timestamps();

            // ── Constraints & Indexes ──────────────────────────────────────────
            // Each account can have only one simulator configuration
            $table->unique(
                ['user_id', 'trading_account_id'],
                'uq_simulator_config_user_account'
            );

            // Python reads active configs frequently
            $table->index(
                ['user_id', 'is_active'],
                'idx_simulator_config_user_active'
            );

            // Config lookup by account (Python's primary read path)
            $table->index(
                ['trading_account_id'],
                'idx_simulator_config_account'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulator_configurations');
    }
};
