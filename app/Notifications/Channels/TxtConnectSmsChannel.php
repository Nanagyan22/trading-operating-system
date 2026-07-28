<?php

// app/Notifications/Channels/TxtConnectSmsChannel.php

declare(strict_types=1);

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * TxtConnectSmsChannel
 *
 * Laravel custom notification channel for TxtConnect SMS API.
 * Registered as 'txt-connect-sms' in the service provider.
 *
 * Each Notification using this channel MUST implement:
 *   toTxtConnect($notifiable): string
 */
final class TxtConnectSmsChannel
{
    /**
     * Send the given notification via TxtConnect SMS API.
     */
    public function send(mixed $notifiable, Notification $notification): void
    {
        // Resolve the recipient phone number
        // Prefer routeNotificationForTxtConnect() if implemented on the model
        $phone = method_exists($notifiable, 'routeNotificationForTxtConnect')
            ? $notifiable->routeNotificationForTxtConnect($notification)
            : ($notifiable->phone ?? null);

        if (empty($phone)) {
            Log::warning('TxtConnectSmsChannel: No phone number for notifiable.', [
                'notifiable_type' => get_class($notifiable),
                'notifiable_id'   => $notifiable->getKey(),
            ]);
            return;
        }

        // Each notification must implement toTxtConnect()
        if (! method_exists($notification, 'toTxtConnect')) {
            Log::error('TxtConnectSmsChannel: Notification missing toTxtConnect() method.', [
                'notification' => get_class($notification),
            ]);
            return;
        }

        $message = $notification->toTxtConnect($notifiable);

        if (empty(trim($message))) {
            Log::warning('TxtConnectSmsChannel: Empty SMS message — skipping.', [
                'notification' => get_class($notification),
            ]);
            return;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('txtconnect.api_key'),
                'Accept'        => 'application/json',
                'Content-Type'  => 'application/json',
            ])->post(config('txtconnect.base_url') . '/send', [
                'to'        => $phone,
                'message'   => $message,
                'sender_id' => config('txtconnect.sender_id'),
                'api_secret' => config('txtconnect.api_secret'),
            ]);

            if ($response->successful()) {
                Log::info('TxtConnectSmsChannel: SMS sent successfully.', [
                    'phone'        => $phone,
                    'notification' => get_class($notification),
                    'response'     => $response->json(),
                ]);
            } else {
                Log::error('TxtConnectSmsChannel: SMS delivery failed.', [
                    'phone'        => $phone,
                    'notification' => get_class($notification),
                    'status'       => $response->status(),
                    'body'         => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('TxtConnectSmsChannel: Exception during SMS send.', [
                'phone'     => $phone,
                'error'     => $e->getMessage(),
                'exception' => $e,
            ]);
        }
    }
}
