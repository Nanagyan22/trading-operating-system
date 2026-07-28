<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the parsed_signals table.
 *
 * PURPOSE:
 * Stores structured, validated trading signals extracted from raw messages
 * OR created manually by the user. These are the actionable trade instructions
 * that the system executes via the Python Playwright service.
 *
 * DATA FLOW:
 * parsed_signals row created (by Python or Laravel manual entry)
 *   → Redis 'trading.commands' receives {"action": "new_signal", "signal_id": N}
 *     → Python reads this row from DB
 *       → Playwright executes the trade on the broker website
 *         → trade_results table updated (Phase 9)
 *
 * DATA ISOLATION:
 * Every query MUST include WHERE user_id = auth()->id()
 * Enforced at the Repository layer — never bypassed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parsed_signals', function (Blueprint $table): void {

            $table->id();

            // ── Ownership ─────────────────────────────────────────────────────
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete()
                  ->comment('Signal owner. ALL queries filter by this column.');

            // ── Source Linkage ────────────────────────────────────────────────
            $table->unsignedBigInteger('raw_signal_id')
                  ->nullable()
                  ->comment('FK to raw_signals.id. NULL for manually entered signals.');

            $table->foreign('raw_signal_id')
                  ->references('id')
                  ->on('raw_signals')
                  ->nullOnDelete();

            // ── Strategy Attribution ──────────────────────────────────────────
            $table->string('strategy_identifier', 64)
                  ->comment('Which StrategyInterface parsed this signal (e.g., lorenzo_vip, manual).');

            // ── Trade Parameters ──────────────────────────────────────────────
            $table->string('asset', 20)
                  ->comment('Normalized asset symbol (e.g., EURUSD, BTCUSDT).');

            $table->string('direction', 10)
                  ->comment('buy | sell — from TradeDirection enum.');

            $table->unsignedInteger('duration_seconds')
                  ->comment('Trade expiry duration in seconds (e.g., 60, 120, 300).');

            $table->decimal('entry_price', 18, 8)
                  ->nullable()
                  ->comment('Suggested entry price. Nullable — not all strategies provide this.');

            $table->decimal('suggested_stake', 10, 2)
                  ->nullable()
                  ->comment('Recommended stake amount in account currency. Optional.');

            $table->decimal('confidence_score', 5, 4)
                  ->default(0.5000)
                  ->comment('Signal confidence (0.0000–1.0000). Used by AI Advisor (Phase 9).');

            // ── Status ────────────────────────────────────────────────────────
            $table->string('status', 20)
                  ->default('pending')
                  ->comment('pending | queued | executed | ignored | invalid | expired');

            // ── Notes / Audit ─────────────────────────────────────────────────
            $table->string('notes', 500)
                  ->nullable()
                  ->comment('User notes for manual signals, or parser notes for automated ones.');

            $table->string('ignore_reason', 255)
                  ->nullable()
                  ->comment('Why this signal was ignored or marked invalid.');

            // ── Broker Targeting ──────────────────────────────────────────────
            $table->string('broker_identifier', 64)
                  ->nullable()
                  ->comment('Target broker for execution. Null = use user active account.');

            // ── Timestamps ────────────────────────────────────────────────────
            $table->timestamp('signal_issued_at')
                  ->useCurrent()
                  ->comment('When the signal was first detected/created.');

            $table->timestamp('expires_at')
                  ->nullable()
                  ->comment('After this timestamp the signal is considered expired and should not be executed.');

            $table->timestamp('queued_at')
                  ->nullable()
                  ->comment('When the signal was published to Redis for execution.');

            $table->timestamps();
            $table->softDeletes()
                  ->comment('Soft delete for audit trail integrity.');

            // ── Indexes ───────────────────────────────────────────────────────
            // Primary feed: all signals for a user, newest first
            $table->index(['user_id', 'signal_issued_at'], 'idx_parsed_signals_user_issued');

            // Status filtering — dashboard shows pending/queued signals
            $table->index(['user_id', 'status'], 'idx_parsed_signals_user_status');

            // Strategy attribution — analytics queries
            $table->index(['user_id', 'strategy_identifier'], 'idx_parsed_signals_user_strategy');

            // Asset filtering
            $table->index(['user_id', 'asset'], 'idx_parsed_signals_user_asset');

            // Source linkage
            $table->index(['raw_signal_id'], 'idx_parsed_signals_raw');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parsed_signals');
    }
};
