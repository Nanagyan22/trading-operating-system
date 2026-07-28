<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the telegram_sessions table.
 *
 * SECURITY NOTES:
 * - 'session_string' is stored as encrypted TEXT (Eloquent cast: encrypted).
 *   Telethon session strings contain full MTProto authentication material.
 *   Exposure would grant complete account access — treat like a private key.
 * - 'phone_number' is stored as encrypted string for PII compliance.
 * - The Python Telethon service writes to this table directly via shared MySQL.
 *
 * LIFECYCLE:
 * pending → waiting_for_code → connected → disconnected / error
 *
 * The Python service updates 'status' and 'session_string' after each step.
 * Laravel reads this table to determine which UI step to render.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_sessions', function (Blueprint $table): void {

            $table->id();

            // ── Ownership ─────────────────────────────────────────────────────
            $table->foreignId('user_id')
                  ->unique() // One Telegram session per user maximum
                  ->constrained('users')
                  ->cascadeOnDelete()
                  ->comment('One active Telegram session per user.');

            // ── Encrypted PII ─────────────────────────────────────────────────
            // Both columns use TEXT to accommodate AES-256 ciphertext length.
            $table->text('phone_number')
                  ->comment('AES-256 encrypted phone number (cast: encrypted). PII — never stored in plaintext.');

            $table->text('session_string')
                  ->nullable()
                  ->comment('AES-256 encrypted Telethon session string. Written by Python after successful auth. Contains full MTProto credentials.');

            // ── Status ────────────────────────────────────────────────────────
            $table->string('status', 30)
                  ->default('pending')
                  ->comment('pending | waiting_for_code | connected | disconnected | error');

            $table->string('last_error', 500)
                  ->nullable()
                  ->comment('Last error message written by the Python Telethon service.');

            // ── Telegram Identity (written by Python after successful auth) ────
            $table->string('telegram_user_id', 50)
                  ->nullable()
                  ->comment('Telegram numeric user ID, populated by Python after successful auth.');

            $table->string('telegram_username', 100)
                  ->nullable()
                  ->comment('Telegram @username if set on the account.');

            $table->string('telegram_first_name', 100)
                  ->nullable()
                  ->comment('First name on the Telegram account.');

            // ── Sync Metadata ─────────────────────────────────────────────────
            $table->timestamp('code_requested_at')
                  ->nullable()
                  ->comment('When Laravel published the REQUEST_CODE command to Redis.');

            $table->timestamp('connected_at')
                  ->nullable()
                  ->comment('When Python confirmed a successful Telethon connection.');

            $table->timestamp('last_activity_at')
                  ->nullable()
                  ->comment('Last time the Python service received a message on this session.');

            $table->timestamps();
            $table->softDeletes()
                  ->comment('Soft delete for audit trail. Hard-deleting sessions would lose connection history.');

            // ── Indexes ───────────────────────────────────────────────────────
            $table->index(['user_id', 'status'], 'idx_telegram_sessions_user_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_sessions');
    }
};
