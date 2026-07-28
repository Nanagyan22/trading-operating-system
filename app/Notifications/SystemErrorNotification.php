<?php

// app/Notifications/SystemErrorNotification.php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\NotificationSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SystemErrorNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $errorMessage,
        private readonly string $context = '',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        $setting = NotificationSetting::where('user_id', $notifiable->id)
            ->where('alert_type', 'system_error')
            ->first();

        $channels = [];

        if ($setting === null || $setting->via_web) {
            $channels[] = 'database';
        }

        if ($setting?->via_email) {
            $channels[] = 'mail';
        }

        // GUARDRAIL: exact channel string
        if ($setting?->via_sms) {
            $channels[] = 'txt-connect-sms';
        }

        return $channels ?: ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(mixed $notifiable): array
    {
        return [
            'type'    => 'system_error',
            'title'   => '🚨 System Error',
            'message' => $this->errorMessage,
            'context' => $this->context,
            'icon'    => '🚨',
            'color'   => 'red',
        ];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('🚨 System Error Alert')
            ->greeting("Hello {$notifiable->name},")
            ->line('A system error has been detected on the Trading Platform.')
            ->line("**Error:** {$this->errorMessage}")
            ->when(
                ! empty($this->context),
                fn ($mail) => $mail->line("**Context:** {$this->context}")
            )
            ->action('View Dashboard', route('dashboard.index'))
            ->line('Please review and take action if required.');
    }

    public function toTxtConnect(mixed $notifiable): string
    {
        $msg = mb_substr($this->errorMessage, 0, 120); // SMS length limit

        return sprintf('[TradingBot] 🚨 System Error: %s', $msg);
    }
}
