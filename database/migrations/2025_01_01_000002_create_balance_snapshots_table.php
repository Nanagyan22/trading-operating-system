<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('balance_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('trading_account_id');
            $table->decimal('balance', 15, 2);
            $table->date('snapshot_date');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            $table->foreign('trading_account_id')
                  ->references('id')
                  ->on('trading_accounts')
                  ->cascadeOnDelete();

            // One snapshot per account per day
            $table->unique(
                ['user_id', 'trading_account_id', 'snapshot_date'],
                'unique_daily_snapshot'
            );

            $table->index(['user_id', 'trading_account_id']);
            $table->index('snapshot_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balance_snapshots');
    }
};
