<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the user_settings table.
 *
 * Stores platform preferences per user.
 * Every user has exactly one settings row with sensible defaults.
 * Created automatically by UserObserver on user registration.
 *
 * Design decision: Single row per user (not key-value store).
 * Simpler, faster queries, and type-safe column definitions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->unique()
                  ->constrained('users')
                  ->cascadeOnDelete();

            // ----------------------------------------------------------------
            // DISPLAY PREFERENCES
            // ----------------------------------------------------------------

            // ISO 4217 currency code for balance display
            $table->string('currency', 10)->default('USD');

            // Currency symbol for display (derived from currency on save)
            $table->string('currency_symbol', 5)->default('$');

            // PHP date format string
            $table->string('date_format', 30)->default('Y-m-d');

            // PHP time format string
            $table->string('time_format', 10)->default('H:i');

            // Number format style: "comma" (1,000.00) or "dot" (1.000,00)
            $table->string('number_format', 10)->default('comma');

            // UI theme preference (dark enforced in Phase 1, stored for future)
            $table->string('theme', 20)->default('dark');

            // ----------------------------------------------------------------
            // NOTIFICATION PREFERENCES
            // ----------------------------------------------------------------

            // Receive notifications via email
            $table->boolean('email_notifications')->default(true);

            // Receive notifications via SMS (requires phone in profile)
            $table->boolean('sms_notifications')->default(false);

            // Notify when a trade is executed
            $table->boolean('trade_notifications')->default(true);

            // Notify when a new signal is received
            $table->boolean('signal_notifications')->default(true);

            // Notify when a risk limit is approached or breached
            $table->boolean('risk_notifications')->default(true);

            // Receive daily performance report via email
            $table->boolean('daily_report_email')->default(false);

            // Receive weekly performance report via email
            $table->boolean('weekly_report_email')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};
