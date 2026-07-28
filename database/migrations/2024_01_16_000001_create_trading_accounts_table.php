<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the trading_accounts table.
 *
 * SECURITY NOTES:
 * - The 'credentials' column stores AES-256 encrypted JSON (handled by Eloquent cast).
 * - The column type is TEXT to accommodate the encrypted ciphertext length.
 * - Never store raw credentials — the Model enforces encryption at the cast layer.
 *
 * DATA ISOLATION:
 * - user_id is a foreign key — every query in the Repository filters by this column.
 * - A composite index on (user_id, broker_identifier) supports fast per-user lookups.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trading_accounts', function (Blueprint $table): void {

            $table->id();

            // ── Ownership ─────────────────────────────────────────────────────
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete()
                  ->comment('Owner of this trading account. All queries filter by this column.');

            // ── Broker Linkage ────────────────────────────────────────────────
            $table->string('broker_identifier', 64)
                  ->comment('Machine-readable broker ID (e.g., pocket_option, quotex, simulator). Resolves via BrokerManager.');

            // ── Display ───────────────────────────────────────────────────────
            $table->string('name', 120)
                  ->comment('User-defined display name (e.g., "My Pocket Option Live Account").');

            $table->string('account_type', 20)
                  ->default('live')
                  ->comment('live | demo — controls which mode Python Playwright targets.');

            // ── Encrypted Credentials ─────────────────────────────────────────
            // SECURITY: Raw credentials NEVER stored here.
            // The Eloquent Model casts this column as "encrypted:array".
            // Laravel uses AES-256-CBC with APP_KEY to encrypt/decrypt transparently.
            $table->text('credentials')
                  ->nullable()
                  ->comment('AES-256 encrypted JSON (cast: encrypted:array). Contains login/API keys. Never stored in plaintext.');

            // ── Financial State ───────────────────────────────────────────────
            $table->decimal('balance', 15, 2)
                  ->default(0.00)
                  ->comment('Last known account balance, synced by the Python service via shared MySQL.');

            $table->decimal('equity', 15, 2)
                  ->default(0.00)
                  ->comment('Last known equity (balance + open P&L).');

            $table->string('currency', 10)
                  ->default('USD')
                  ->comment('Account base currency.');

            // ── Status & Lifecycle ─────────────────────────────────────────────
            $table->boolean('is_active')
                  ->default(false)
                  ->comment('Whether this account is the currently selected/active trading account for the user.');

            $table->string('status', 30)
                  ->default('pending_verification')
                  ->comment('pending_verification | verified | connection_error | suspended | disconnected');

            $table->string('last_error', 500)
                  ->nullable()
                  ->comment('Last connection or verification error message from the Python service.');

            // ── Sync Metadata ──────────────────────────────────────────────────
            $table->timestamp('last_synced_at')
                  ->nullable()
                  ->comment('When the Python service last successfully synced balance/status.');

            $table->timestamp('last_trade_at')
                  ->nullable()
                  ->comment('When the last trade was executed on this account.');

            // ── Notes ──────────────────────────────────────────────────────────
            $table->string('notes', 500)
                  ->nullable()
                  ->comment('Optional user notes about this account.');

            $table->timestamps();
            $table->softDeletes()
                  ->comment('Soft delete — never hard-delete trading accounts (audit trail).');

            // ── Indexes ────────────────────────────────────────────────────────
            // Primary lookup: all accounts belonging to a user
            $table->index(['user_id'], 'idx_trading_accounts_user_id');

            // Fast lookup for a specific broker account for a user
            $table->index(['user_id', 'broker_identifier'], 'idx_trading_accounts_user_broker');

            // The dashboard only shows active accounts — this index is hit frequently
            $table->index(['user_id', 'is_active'], 'idx_trading_accounts_user_active');

            // Status filter for monitoring screens
            $table->index(['user_id', 'status'], 'idx_trading_accounts_user_status');

            // Prevent duplicate account names per user
            $table->unique(['user_id', 'name'], 'uq_trading_accounts_user_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trading_accounts');
    }
};
