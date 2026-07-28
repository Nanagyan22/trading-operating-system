<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the raw_signals table.
 *
 * PURPOSE:
 * Stores the raw, unprocessed messages received from Telegram channels
 * by the Python Telethon service. This is the immutable audit log of
 * everything that arrived — parsed or not.
 *
 * DATA FLOW:
 * Python Telethon receives Telegram message
 *   → Inserts row into raw_signals (this table)
 *     → Attempts to parse → inserts into parsed_signals
 *       → Publishes to Redis 'trading.commands' for execution
 *
 * ISOLATION NOTE:
 * raw_signals is linked to user_telegram_channels (and thus to a user),
 * but queries always join through the channel to enforce user ownership.
 * Direct user_id is denormalized here for query performance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_signals', function (Blueprint $table): void {

            $table->id();

            // ── Ownership (denormalized for query performance) ─────────────────
            $table->unsignedBigInteger('user_id')
                  ->comment('Denormalized owner for fast per-user filtering. Always matches channel owner.');

            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            // ── Source Linkage ────────────────────────────────────────────────
            $table->unsignedBigInteger('channel_id')
                  ->nullable()
                  ->comment('FK to user_telegram_channels.id. Null for manual or API-sourced signals.');

            $table->foreign('channel_id')
                  ->references('id')
                  ->on('user_telegram_channels')
                  ->nullOnDelete();

            // ── Raw Message Data ──────────────────────────────────────────────
            $table->string('telegram_message_id', 50)
                  ->nullable()
                  ->comment('Telegram internal message ID. Used for deduplication.');

            $table->text('raw_text')
                  ->comment('The exact, unmodified text of the Telegram message. Never altered.');

            $table->string('sender_name', 255)
                  ->nullable()
                  ->comment('Display name of the message sender in Telegram.');

            $table->string('source_type', 20)
                  ->default('telegram')
                  ->comment('telegram | manual | api | replay — origin of the raw signal.');

            // ── Processing State ──────────────────────────────────────────────
            $table->boolean('was_parsed')
                  ->default(false)
                  ->comment('Whether a parsed_signal row was successfully created from this raw signal.');

            $table->string('parse_failure_reason', 500)
                  ->nullable()
                  ->comment('Why parsing failed, if was_parsed = false. Written by Python.');

            // ── Timestamps ────────────────────────────────────────────────────
            $table->timestamp('received_at')
                  ->useCurrent()
                  ->comment('When Python received this message from Telegram.');

            $table->timestamps();

            // ── Indexes ───────────────────────────────────────────────────────
            // Primary signal feed lookup: all raw signals for a user, newest first
            $table->index(['user_id', 'received_at'], 'idx_raw_signals_user_received');

            // Per-channel signal history
            $table->index(['channel_id', 'received_at'], 'idx_raw_signals_channel_received');

            // Deduplication check: user + telegram message ID
            $table->unique(
                ['user_id', 'telegram_message_id'],
                'uq_raw_signals_user_telegram_msg'
            );

            // Filter unparsed signals for reprocessing
            $table->index(['user_id', 'was_parsed'], 'idx_raw_signals_user_parsed');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_signals');
    }
};
