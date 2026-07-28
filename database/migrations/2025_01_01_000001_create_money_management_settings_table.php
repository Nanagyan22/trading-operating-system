<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('money_management_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('trading_account_id');
            $table->string('strategy_type', 50)->default('FLAT');
            $table->decimal('base_stake_amount', 15, 2);
            $table->decimal('max_stake_amount', 15, 2);
            $table->decimal('martingale_multiplier', 8, 4)->nullable();
            $table->decimal('compound_percentage', 8, 4)->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            $table->foreign('trading_account_id')
                  ->references('id')
                  ->on('trading_accounts')
                  ->cascadeOnDelete();

            // One setting row per account per user
            $table->unique(['user_id', 'trading_account_id'], 'unique_user_trading_account');

            $table->index('user_id');
            $table->index('trading_account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('money_management_settings');
    }
};
