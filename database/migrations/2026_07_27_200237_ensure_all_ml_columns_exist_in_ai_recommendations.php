<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_recommendations', function (Blueprint $table) {
            // Check and add every required ML column safely
            if (!Schema::hasColumn('ai_recommendations', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'asset')) {
                $table->string('asset')->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'strategy_id')) {
                $table->unsignedBigInteger('strategy_id')->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'recommendation_type')) {
                $table->string('recommendation_type')->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'recommendation_text')) {
                $table->text('recommendation_text')->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'confidence_score')) {
                $table->decimal('confidence_score', 8, 4)->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'analyzed_trade_count')) {
                $table->integer('analyzed_trade_count')->default(0);
            }
            if (!Schema::hasColumn('ai_recommendations', 'win_rate')) {
                $table->decimal('win_rate', 8, 4)->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'avg_profit_loss')) {
                $table->decimal('avg_profit_loss', 10, 4)->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'max_drawdown')) {
                $table->decimal('max_drawdown', 10, 4)->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'volatility_score')) {
                $table->decimal('volatility_score', 14, 6)->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'metadata')) {
                $table->json('metadata')->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (!Schema::hasColumn('ai_recommendations', 'is_applied')) {
                $table->boolean('is_applied')->default(false);
            }
            if (!Schema::hasColumn('ai_recommendations', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        // No down method needed for this safety check
    }
};
