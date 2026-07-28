<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_recommendations', function (Blueprint $table) {
            // Safely add ALL missing columns without strict positioning
            if (!Schema::hasColumn('ai_recommendations', 'asset')) {
                $table->string('asset')->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'strategy_id')) {
                $table->unsignedBigInteger('strategy_id')->nullable();
            }
            if (!Schema::hasColumn('ai_recommendations', 'analyzed_trade_count')) {
                $table->integer('analyzed_trade_count')->default(0);
            }
            if (!Schema::hasColumn('ai_recommendations', 'win_rate')) {
                $table->decimal('win_rate', 10, 4)->nullable();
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
            if (!Schema::hasColumn('ai_recommendations', 'is_applied')) {
                $table->boolean('is_applied')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_recommendations', function (Blueprint $table) {
            $table->dropColumn([
                'asset',
                'strategy_id',
                'analyzed_trade_count',
                'win_rate',
                'avg_profit_loss',
                'max_drawdown',
                'volatility_score',
                'is_applied'
            ]);
        });
    }
};
