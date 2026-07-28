<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds strategy_id FK to user_telegram_channels.
 *
 * ARCHITECTURAL NOTE:
 * The existing `strategy_identifier` VARCHAR(64) column is intentionally
 * preserved. The Python Telethon service reads that column to determine
 * which signal parser class to instantiate. Do NOT remove it.
 *
 * This new `strategy_id` column is the Laravel-side relationship,
 * allowing Eloquent to join channels → strategies → trading accounts
 * in a single query chain. Both columns serve different masters.
 *
 * Nullable because existing channels have no strategy_id yet,
 * and channels can exist in a "monitored but unassigned" state.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_telegram_channels', function (Blueprint $table): void {

            $table->foreignId('strategy_id')
                  ->nullable()
                  ->after('telegram_session_id')
                  ->constrained('strategies')
                  ->nullOnDelete()
                  ->comment('The Strategy this channel feeds signals into. Nullable = unassigned.');

            $table->index(['user_id', 'strategy_id'], 'idx_channels_user_strategy');
        });
    }

    public function down(): void
    {
        Schema::table('user_telegram_channels', function (Blueprint $table): void {
            $table->dropForeign(['strategy_id']);
            $table->dropIndex('idx_channels_user_strategy');
            $table->dropColumn('strategy_id');
        });
    }
};
