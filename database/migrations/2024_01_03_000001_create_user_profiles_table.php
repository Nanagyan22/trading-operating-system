<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the user_profiles table.
 *
 * This table extends the users table with personal information.
 * Every user has exactly one profile row, created automatically
 * by the UserObserver when a user registers.
 *
 * Design decision: Separate from users table to keep auth concerns
 * isolated from profile concerns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->unique()
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Display name shown in the UI (different from auth name)
            $table->string('display_name', 100)->nullable();

            // Phone number for SMS notifications (Phase 13)
            $table->string('phone', 30)->nullable();

            // Country for reporting and compliance
            $table->string('country', 100)->nullable();

            // Timezone used for all date/time display and scheduling
            // Stored as PHP timezone string e.g. "Africa/Nairobi", "Europe/London"
            $table->string('timezone', 100)->default('UTC');

            // Optional bio / notes about the trader
            $table->text('bio')->nullable();

            // Avatar file path relative to storage/app/public
            $table->string('avatar_path', 500)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
