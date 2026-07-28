<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the trades table.
 *
 * PURPOSE:
 * The single source of truth for every trade across its full lifecycle.
 * From the moment a signal is queued, through Playwright execution on the
 * broker website, to the final WIN/LOSS/TIE outcome.
 *
 * DATA FLOW:
 *   1. Laravel inserts a PENDING trade (from signal queue or manual action).
 *   2. Laravel publishes {"action":"execute_trade","trade_id":N} to Redis.
 *   3. Python Playwright reads the trade row, launches browser, executes.
 *   4. Python updates status → EXECUTING, then later → WON/LOST/TIE.
 *   5. Python writes profit_loss, payout_percentage, closed_at back to this table.
 *   6. Laravel reads this table to render the live dashboard.
 *
 * CANCELLATION:
 *   User clicks Cancel on a PENDING trade → Laravel updates to CANCELLED
 *   and publishes {"action":"cancel_trade","trade_id":N} to Redis so Python
 *   skips it if it hasn't picked it up yet.
 *
 * ISOLATION:
 *   Every read query MUST include WHERE user_id = auth()->id().
 *   Enforced at the Repository layer. Controllers never touch this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trades', function (Blueprint $table): void {

            $table->id();

            // ── Ownership ─────────────────────────────────────────────────────
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete()
                  ->comment('Trade owner. ALL queries filter by this.');

            // ── Account & Signal Linkage ──────────────────────────────────────
            $table->foreignId('trading_account_id')
                  ->constrained('trading_accounts')
                  ->cascadeOnDelete()
                  ->comment('Which broker account this trade is/was executed on.');

            $table->unsignedBigInteger('parsed_signal_id')
                  ->nullable()
                  ->comment('FK to parsed_signals. NULL for trades not originating from a signal.');

            $table->foreign('parsed_signal_id')
                  ->references('id')
                  ->on('parsed_signals')
                  ->nullOnDelete();

            // ── Trade Parameters ──────────────────────────────────────────────
            $table->string('asset', 20)
                  ->comment('Asset symbol (e.g., EURUSD, BTCUSDT).');

            $table->string('direction', 10)
                  ->comment('buy | sell — from TradeDirection enum.');

            $table->unsignedInteger('duration_seconds')
                  ->comment('Trade expiry duration in seconds.');

            $table->decimal('stake_amount', 12, 2)
                  ->comment('Amount wagered in account currency.');

            // ── Broker Response ───────────────────────────────────────────────
            $table->string('broker_trade_id', 100)
                  ->nullable()
                  ->comment('Trade ID assigned by the broker platform (written by Python).');

            $table->decimal('payout_percentage', 6, 2)
                  ->nullable()
                  ->comment('Broker payout % at time of execution (e.g., 85.00). Written by Python.');

            $table->decimal('entry_price', 18, 8)
                  ->nullable()
                  ->comment('Asset price at trade entry. Written by Python.');

            $table->decimal('exit_price', 18, 8)
                  ->nullable()
                  ->comment('Asset price at trade close. Written by Python.');

            // ── Result ────────────────────────────────────────────────────────
            $table->string('status', 20)
                  ->default('pending')
                  ->comment('pending | executing | won | lost | tie | cancelled | failed');

            $table->decimal('profit_loss', 12, 2)
                  ->nullable()
                  ->comment('Net P&L. Positive = profit, negative = loss, zero = tie. Written by Python.');

            $table->string('failure_reason', 500)
                  ->nullable()
                  ->comment('Why execution failed (written by Python).');

            // ── Timestamps ────────────────────────────────────────────────────
            $table->timestamp('executed_at')
                  ->nullable()
                  ->comment('When Python placed the trade on the broker.');

            $table->timestamp('closed_at')
                  ->nullable()
                  ->comment('When the trade result was determined by Python.');

            $table->timestamps();
            $table->softDeletes()
                  ->comment('Soft delete for audit trail.');

            // ── Indexes ───────────────────────────────────────────────────────
            // Primary lookup: all trades for a user
            $table->index(['user_id', 'created_at'], 'idx_trades_user_created');

            // Pending queue — Python polls this frequently
            $table->index(
                ['user_id', 'status', 'created_at'],
                'idx_trades_user_status_created'
            );

            // Active trades (executing) — dashboard live feed
            $table->index(
                ['user_id', 'status'],
                'idx_trades_user_status'
            );

            // Account-level trade history
            $table->index(
                ['trading_account_id', 'status'],
                'idx_trades_account_status'
            );

            // Signal attribution
            $table->index(['parsed_signal_id'], 'idx_trades_signal');

            // Broker trade ID lookup
            $table->index(['broker_trade_id'], 'idx_trades_broker_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trades');
    }
};
