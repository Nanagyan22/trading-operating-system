<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds broker account and Telegram session linkage to strategies.
 *
 * Before this migration, strategies were orphaned — they had no connection
 * to a trading account or a Telegram signal source.
 *
 * After this migration, a Strategy represents the full execution pipeline:
 *   [Telegram Channel] → [Strategy Parser] → [Trading Account] → [Broker]
 *
 * Both FKs are nullable — a strategy can be saved in draft state
 * before the user has configured their broker account or Telegram session.
 *
 * IMPORTANT: strategy_identifier on user_telegram_channels is NOT removed.
 * The Python service still reads that column to know which parser to use.
 * This migration adds strategy_id as the Laravel-side relationship.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('strategies', function (Blueprint $table): void {

            // ── Broker Account Link ───────────────────────────────────────────
            $table->foreignId('trading_account_id')
                  ->nullable()
                  ->after('user_id')
                  ->constrained('trading_accounts')
                  ->nullOnDelete()
                  ->comment('Which broker account executes trades for this strategy.');

            // ── Telegram Session Link ─────────────────────────────────────────
            $table->foreignId('telegram_session_id')
                  ->nullable()
                  ->after('trading_account_id')
                  ->constrained('telegram_sessions')
                  ->nullOnDelete()
                  ->comment('Which Telegram session provides signals for this strategy.');

            // ── Indexes ───────────────────────────────────────────────────────
            $table->index(['user_id', 'trading_account_id'], 'idx_strategies_user_account');
            $table->index(['user_id', 'is_active'],          'idx_strategies_user_active');
        });
    }

    public function down(): void
    {
        Schema::table('strategies', function (Blueprint $table): void {
            $table->dropForeign(['trading_account_id']);
            $table->dropForeign(['telegram_session_id']);
            $table->dropIndex('idx_strategies_user_account');
            $table->dropIndex('idx_strategies_user_active');
            $table->dropColumn(['trading_account_id', 'telegram_session_id']);
        });
    }
};
