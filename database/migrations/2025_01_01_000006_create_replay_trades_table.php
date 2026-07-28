<?php

// database/migrations/2025_01_01_000006_create_replay_trades_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('replay_trades', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('replay_session_id');

            // GUARDRAIL: asset — NOT symbol
            $table->string('asset', 50);

            // Trade direction
            $table->enum('direction', ['buy', 'sell']);

            // GUARDRAIL: monetary columns — stake_amount and profit_loss
            $table->decimal('stake_amount', 15, 2);
            $table->decimal('profit_loss',  15, 2)->default(0.00);

            // GUARDRAIL: only permitted statuses for a closed trade
            $table->enum('status', ['won', 'lost', 'tie']);

            // Trade timing
            $table->timestamp('entry_time');
            $table->timestamp('exit_time')->nullable();

            $table->timestamps();

            // ---------------------------------------------------------------
            // Foreign key — cascade delete when parent session is removed
            // ---------------------------------------------------------------
            $table->foreign('replay_session_id')
                  ->references('id')
                  ->on('replay_sessions')
                  ->cascadeOnDelete();

            // ---------------------------------------------------------------
            // Indexes
            // ---------------------------------------------------------------
            $table->index('replay_session_id',              'idx_replay_trades_session');
            $table->index(['replay_session_id', 'status'],  'idx_replay_trades_session_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replay_trades');
    }
};
