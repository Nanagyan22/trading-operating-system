<?php

// database/migrations/2025_01_01_000010_create_notification_settings_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');

            // The type of event this row controls
            // Valid: trade_completed, goal_reached, isre_alert, system_error
            $table->string('alert_type', 50);

            // Delivery channel toggles
            $table->boolean('via_web')      ->default(true);
            $table->boolean('via_email')    ->default(false);
            $table->boolean('via_telegram') ->default(false);
            $table->boolean('via_sms')      ->default(false);

            $table->timestamps();

            // ---------------------------------------------------------------
            // Constraints
            // ---------------------------------------------------------------
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            // One row per alert type per user
            $table->unique(
                ['user_id', 'alert_type'],
                'unique_notification_settings_user_type'
            );

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
