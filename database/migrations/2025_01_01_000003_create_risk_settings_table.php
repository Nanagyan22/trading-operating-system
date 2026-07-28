<?php

// database/migrations/2025_01_01_000003_create_risk_settings_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('trading_account_id');

            // Maximum monetary loss allowed in a single trading day
            $table->decimal('max_daily_loss', 15, 2)->default(0.00);

            // Maximum number of trades allowed in a single trading day
            $table->unsignedSmallInteger('max_daily_trades')->default(0);

            // When true, Python halts trading the moment a limit is breached
            $table->boolean('stop_trading_on_breach')->default(true);

            // Set to true by Python (or manually) when a limit has been breached
            $table->boolean('is_circuit_broken')->default(false);

            // Timestamp of when the circuit was tripped — null when not broken
            $table->timestamp('circuit_broken_at')->nullable();

            // Only updated_at; created_at is not needed for a settings row
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            // ---------------------------------------------------------------
            // Constraints
            // ---------------------------------------------------------------
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            $table->foreign('trading_account_id')
                  ->references('id')
                  ->on('trading_accounts')
                  ->cascadeOnDelete();

            // One risk-settings row per account per user
            $table->unique(
                ['user_id', 'trading_account_id'],
                'unique_risk_user_account'
            );

            $table->index('user_id');
            $table->index('is_circuit_broken'); // Python queries broken accounts frequently
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_settings');
    }
};
