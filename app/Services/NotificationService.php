<?php

// app/Services/NotificationService.php

declare(strict_types=1);

namespace App\Services;

use App\Models\NotificationSetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

/**
 * NotificationService
 *
 * Handles notification settings management and
 * web inbox retrieval for the authenticated user.
 *
 * GUARDRAIL: Every query enforces ->where('user_id', Auth::id())
 */
final class NotificationService
{
    // =========================================================================
    // Settings Management
    // =========================================================================

    /**
     * Retrieve or create default notification settings for all 4 alert types.
     * Ensures every user always has a complete settings record.
     *
     * @return Collection<int, NotificationSetting>
     */
    public function getUserSettings(): Collection
    {
        $userId = Auth::id();

        // Ensure all 4 alert types have a row — create defaults if missing
        foreach (NotificationSetting::ALERT_TYPES as $alertType) {
            NotificationSetting::firstOrCreate(
                [
                    'user_id'    => $userId,
                    'alert_type' => $alertType,
                ],
                [
                    'via_web'      => true,   // Default: web inbox ON
                    'via_email'    => false,
                    'via_telegram' => false,
                    'via_sms'      => false,
                ]
            );
        }

        return NotificationSetting::where('user_id', $userId) // DATA ISOLATION
            ->orderByRaw("CASE alert_type
                    WHEN 'trade_completed' THEN 1
                    WHEN 'goal_reached' THEN 2
                    WHEN 'isre_alert' THEN 3
                    WHEN 'system_error' THEN 4
                    ELSE 5
                END")
            ->get();
    }

    /**
     * Update notification channel toggles for each alert type.
     *
     * $data shape expected (all keys optional — unchecked checkboxes are absent):
     * [
     *   'trade_completed' => ['via_web' => true, 'via_email' => false, ...],
     *   'goal_reached'    => [...],
     *   ...
     * ]
     *
     * GUARDRAIL: ownership enforced via user_id constraint on update.
     *
     * @param  array<string, array<string, bool>>  $data
     */
    public function updateSettings(array $data): void
    {
        $userId = Auth::id();

        foreach (NotificationSetting::ALERT_TYPES as $alertType) {
            $prefs = $data[$alertType] ?? [];

            NotificationSetting::where('user_id', $userId)   // DATA ISOLATION
                ->where('alert_type', $alertType)
                ->update([
                    'via_web'      => (bool) ($prefs['via_web']      ?? false),
                    'via_email'    => (bool) ($prefs['via_email']    ?? false),
                    'via_telegram' => (bool) ($prefs['via_telegram'] ?? false),
                    'via_sms'      => (bool) ($prefs['via_sms']      ?? false),
                ]);
        }
    }

    // =========================================================================
    // Inbox Management
    // =========================================================================

    /**
     * Return all notifications for the authenticated user, paginated.
     * Uses Laravel's built-in notifications relationship.
     *
     * @return LengthAwarePaginator<DatabaseNotification>
     */
    public function getAllNotificationsPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return Auth::user()
            ->notifications()
            ->paginate($perPage);
    }

    /**
     * Return only unread notifications for the authenticated user.
     *
     * @return Collection<int, DatabaseNotification>
     */
    public function getUnreadWebNotifications(): Collection
    {
        return Auth::user()->unreadNotifications;
    }

    /**
     * Mark all of the current user's notifications as read.
     */
    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
    }

    /**
     * Mark a single notification as read.
     * Ownership is implicit — notifications() is already scoped to the user.
     */
    public function markOneAsRead(string $notificationId): void
    {
        $notification = Auth::user()
            ->notifications()
            ->where('id', $notificationId)
            ->first();

        $notification?->markAsRead();
    }

    /**
     * Count of unread notifications — used for nav badge.
     */
    public function unreadCount(): int
    {
        return Auth::user()->unreadNotifications->count();
    }
}
