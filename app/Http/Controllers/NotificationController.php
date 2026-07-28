<?php

// app/Http/Controllers/NotificationController.php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\NotificationSetting;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $service,
    ) {}

    // =========================================================================
    // index — Inbox + Preferences
    // ROUTE NAME: notifications.index
    // =========================================================================

    public function index(): View
    {
        $notifications = $this->service->getAllNotificationsPaginated(perPage: 15);
        $settings      = $this->service->getUserSettings();
        $unreadCount   = $this->service->unreadCount();
        $alertLabels   = NotificationSetting::ALERT_LABELS;
        $alertDescriptions = NotificationSetting::ALERT_DESCRIPTIONS;
        $alertIcons    = NotificationSetting::ALERT_ICONS;

        return view('notifications.index', compact(
            'notifications',
            'settings',
            'unreadCount',
            'alertLabels',
            'alertDescriptions',
            'alertIcons',
        ));
    }

    // =========================================================================
    // markAsRead — single notification
    // ROUTE NAME: notifications.markAsRead
    // =========================================================================

    public function markAsRead(string $id): RedirectResponse
    {
        $this->service->markOneAsRead($id);

        return back()->with('success', 'Notification marked as read.');
    }

    // =========================================================================
    // markAllAsRead
    // ROUTE NAME: notifications.markAllAsRead
    // =========================================================================

    public function markAllAsRead(): RedirectResponse
    {
        $this->service->markAllAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    // =========================================================================
    // updateSettings — save preferences
    // ROUTE NAME: notifications.settings.update
    // =========================================================================

    public function updateSettings(Request $request): RedirectResponse
    {
        // Validate the nested settings structure
        $validated = $request->validate([
            'settings'                            => ['sometimes', 'array'],
            'settings.*.via_web'                  => ['sometimes', 'boolean'],
            'settings.*.via_email'                => ['sometimes', 'boolean'],
            'settings.*.via_telegram'             => ['sometimes', 'boolean'],
            'settings.*.via_sms'                  => ['sometimes', 'boolean'],
        ]);

        // Normalise: HTML checkboxes only appear when checked,
        // so we build a complete structure with defaults
        $settingsInput = [];
        foreach (NotificationSetting::ALERT_TYPES as $alertType) {
            $raw = $request->input("settings.{$alertType}", []);
            $settingsInput[$alertType] = [
                'via_web'      => isset($raw['via_web']),
                'via_email'    => isset($raw['via_email']),
                'via_telegram' => isset($raw['via_telegram']),
                'via_sms'      => isset($raw['via_sms']),
            ];
        }

        $this->service->updateSettings($settingsInput);

        return redirect()
            ->route('notifications.index', ['tab' => 'preferences'])
            ->with('success', 'Notification preferences saved successfully.');
    }
}
