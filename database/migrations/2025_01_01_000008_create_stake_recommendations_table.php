<?php

// database/migrations/2025_01_01_000008_create_stake_recommendations_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stake_recommendations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');

            // GUARDRAIL: monetary columns — current and recommended stake amounts
            $table->decimal('current_stake',     15, 2);
            $table->decimal('recommended_stake', 15, 2);

            // Python's verdict for this analysis cycle
            $table->enum('action', ['increase', 'maintain', 'reduce']);

            // 0–100 confidence from Python's ML analysis
            $table->unsignedTinyInteger('confidence_score')->default(0);

            // Python writes a structured JSON object with 8 risk/performance factors
            // e.g.: {"win_rate": "72% above threshold", "drawdown": "Low at 4.2%", ...}
            $table->json('reasons');

            // True once the user clicks "Accept AI Stake"
            $table->boolean('is_applied')->default(false);

            $table->timestamps();

            // ---------------------------------------------------------------
            // Foreign key
            // ---------------------------------------------------------------
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            // Indexes
            $table->index(['user_id', 'is_applied'],  'idx_recommendations_user_applied');
            $table->index(['user_id', 'created_at'],  'idx_recommendations_user_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stake_recommendations');
    }
};
