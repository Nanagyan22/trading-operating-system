<?php

// database/migrations/2025_01_01_000004_create_analytics_snapshots_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');

            // Nullable — some metrics are global (across all accounts)
            $table->unsignedBigInteger('trading_account_id')->nullable();

            // e.g. 'win_rate_by_asset', 'daily_pnl', 'equity_curve',
            //      'sharpe_ratio', 'drawdown_series'
            $table->string('metric_type', 100);

            // Python writes arbitrary JSON structures here
            $table->json('metric_data');

            // When Python calculated this snapshot
            $table->timestamp('calculated_at')->useCurrent();

            // ---------------------------------------------------------------
            // No updated_at — each Python run inserts a new row
            // ---------------------------------------------------------------
            $table->timestamps(); // created_at only needed; updated_at kept for Laravel compat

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

            // Common query patterns
            $table->index(['user_id', 'metric_type'],              'idx_analytics_user_metric');
            $table->index(['user_id', 'trading_account_id'],       'idx_analytics_user_account');
            $table->index(['user_id', 'metric_type', 'calculated_at'], 'idx_analytics_latest');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_snapshots');
    }
};
