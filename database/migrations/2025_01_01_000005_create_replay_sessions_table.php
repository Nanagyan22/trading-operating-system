<?php

// database/migrations/2025_01_01_000005_create_replay_sessions_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('replay_sessions', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('strategy_id')->nullable();

            // GUARDRAIL: asset — NOT symbol, currency_pair, or pair
            $table->string('asset', 50);

            $table->date('start_date');
            $table->date('end_date');

            // GUARDRAIL: monetary columns
            $table->decimal('initial_balance', 15, 2);
            $table->decimal('final_balance',   15, 2)->nullable();

            // Session lifecycle status
            $table->enum('status', ['pending', 'running', 'completed', 'failed'])
                  ->default('pending');

            $table->timestamps();

            // ---------------------------------------------------------------
            // Foreign keys
            // ---------------------------------------------------------------
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            $table->foreign('strategy_id')
                  ->references('id')
                  ->on('strategies')
                  ->nullOnDelete();

            // ---------------------------------------------------------------
            // Indexes
            // ---------------------------------------------------------------
            $table->index(['user_id', 'status'],     'idx_replay_sessions_user_status');
            $table->index(['user_id', 'created_at'], 'idx_replay_sessions_user_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replay_sessions');
    }
};
