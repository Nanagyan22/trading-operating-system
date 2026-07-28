<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_telegram_channels', function (Blueprint $table): void {

            $table->id();

            $table->foreignId('user_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->foreignId('telegram_session_id')
                  ->constrained('telegram_sessions')
                  ->cascadeOnDelete();

            $table->string('channel_id')->index();

            $table->string('channel_username')
                  ->nullable();

            $table->string('channel_title');

            $table->string('channel_type')
                  ->default('channel');

            $table->unsignedInteger('member_count')
                  ->nullable();

            $table->boolean('is_active')
                  ->default(true);

            // Python parser selector
            $table->string('strategy_identifier', 64)
                  ->nullable();

            $table->timestamp('last_message_at')
                  ->nullable();

            $table->unsignedInteger('signals_received_count')
                  ->default(0);

            $table->timestamps();

            $table->unique(
                ['telegram_session_id', 'channel_id'],
                'unique_session_channel'
            );

            $table->index(
                ['user_id', 'is_active'],
                'idx_channels_user_active'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_telegram_channels');
    }
};
