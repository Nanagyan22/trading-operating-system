<?php

// database/migrations/2025_01_01_000007_create_trading_goals_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trading_goals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');

            // The financial target the user wants to reach
            $table->decimal('target_amount', 15, 2);

            // Optional deadline — null means "no specific date"
            $table->date('target_date')->nullable();

            // The balance when this goal was created (baseline)
            $table->decimal('starting_balance', 15, 2);

            // Goal lifecycle — only one 'active' goal per user at a time
            $table->enum('status', ['active', 'reached', 'abandoned'])
                  ->default('active');

            $table->timestamps();

            // ---------------------------------------------------------------
            // Foreign key
            // ---------------------------------------------------------------
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            // Indexes
            $table->index(['user_id', 'status'], 'idx_goals_user_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trading_goals');
    }
};
