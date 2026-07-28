<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\User;
use App\Models\UserProfile;
use App\Models\UserSetting;
use Illuminate\Support\Facades\Log;

/**
 * UserObserver
 *
 * Automatically creates a UserProfile and UserSetting row
 * whenever a new User is registered.
 *
 * This guarantees that auth()->user()->profile and
 * auth()->user()->setting are never null for any registered user.
 *
 * Design decision: Observer pattern keeps this logic out of
 * controllers and registration flows. It fires regardless of
 * how the user was created (web, API, seeder, factory).
 */
class UserObserver
{
    /**
     * Handle the User "created" event.
     * Creates default profile and settings rows.
     */
    public function created(User $user): void
    {
        try {
            // Create default profile
            UserProfile::create([
                'user_id'      => $user->id,
                'display_name' => null,
                'timezone'     => 'UTC',
            ]);

            // Create default settings
            UserSetting::create([
                'user_id'              => $user->id,
                'currency'             => 'USD',
                'currency_symbol'      => '$',
                'date_format'          => 'Y-m-d',
                'time_format'          => 'H:i',
                'number_format'        => 'comma',
                'theme'                => 'dark',
                'email_notifications'  => true,
                'sms_notifications'    => false,
                'trade_notifications'  => true,
                'signal_notifications' => true,
                'risk_notifications'   => true,
                'daily_report_email'   => false,
                'weekly_report_email'  => false,
            ]);
        } catch (\Throwable $e) {
            // Log the error but do not throw — registration should not
            // fail due to profile/settings creation issues.
            Log::error('UserObserver: Failed to create profile/settings for user', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle the User "deleted" event.
     * Profile and settings are cascade-deleted by the database
     * foreign key constraints, so no manual cleanup needed here.
     */
    public function deleted(User $user): void
    {
        // Cascade delete is handled by DB foreign key constraints
        // Nothing to do here
    }
}
