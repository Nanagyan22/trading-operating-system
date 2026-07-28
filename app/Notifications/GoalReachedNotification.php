<?php

// app/Notifications/GoalReachedNotification.php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\NotificationSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GoalReachedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly float  $targetAmount,
        private readonly float  $currentBalance,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        $setting = NotificationSetting::where('user_id', $notifiable->id)
            ->where('alert_type', 'goal_reached')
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
            'type'    => 'goal_reached',
            'title'   => '🎯 Financial Goal Reached!',
            'message' => sprintf(
                'Congratulations! Your balance of $%s has reached your target of $%s.',
                number_format($this->currentBalance, 2),
                number_format($this->targetAmount, 2)
            ),
            'icon'    => '🏆',
            'color'   => 'emerald',
        ];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('🎯 Financial Goal Reached!')
            ->greeting("Congratulations, {$notifiable->name}!")
            ->line('You have reached your financial trading goal.')
            ->line('Current Balance: **$' . number_format($this->currentBalance, 2) . '**')
            ->line('Target Amount: **$' . number_format($this->targetAmount, 2) . '**')
            ->action('View Goals', route('isre.index'))
            ->line('Set your next goal to keep the momentum going!');
    }

    public function toTxtConnect(mixed $notifiable): string
    {
        return sprintf(
            '[TradingBot] 🎯 Goal Reached! Balance: $%s / Target: $%s. Congrats!',
            number_format($this->currentBalance, 2),
            number_format($this->targetAmount, 2)
        );
    }
}
