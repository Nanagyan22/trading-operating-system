<?php

// app/Notifications/IsreAlertNotification.php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\NotificationSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IsreAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $action,           // increase | maintain | reduce
        private readonly float  $recommendedStake,
        private readonly int    $confidenceScore,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        $setting = NotificationSetting::where('user_id', $notifiable->id)
            ->where('alert_type', 'isre_alert')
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
        $actionIcon = match ($this->action) {
            'increase' => '📈',
            'reduce'   => '📉',
            default    => '➡️',
        };

        return [
            'type'    => 'isre_alert',
            'title'   => "🤖 AI Stake Advisor: " . ucfirst($this->action),
            'message' => sprintf(
                '%s Python recommends to %s your stake to $%s (Confidence: %d%%)',
                $actionIcon,
                $this->action,
                number_format($this->recommendedStake, 2),
                $this->confidenceScore
            ),
            'icon'    => $actionIcon,
            'color'   => match($this->action) {
                'increase' => 'emerald',
                'reduce'   => 'red',
                default    => 'yellow',
            },
            'action'            => $this->action,
            'recommended_stake' => $this->recommendedStake,
            'confidence_score'  => $this->confidenceScore,
        ];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('🤖 AI Stake Advisor: ' . ucfirst($this->action))
            ->greeting("Hello {$notifiable->name},")
            ->line('The AI Stake Advisor has a new recommendation for you.')
            ->line("Action: **" . strtoupper($this->action) . "**")
            ->line("Recommended Stake: **\$" . number_format($this->recommendedStake, 2) . "**")
            ->line("Confidence Score: **{$this->confidenceScore}%**")
            ->action('View Recommendation', route('isre.index'))
            ->line('Log in to review and accept the recommendation.');
    }

    public function toTxtConnect(mixed $notifiable): string
    {
        return sprintf(
            '[TradingBot] 🤖 AI Advisor: %s stake to $%s | Confidence: %d%%',
            ucfirst($this->action),
            number_format($this->recommendedStake, 2),
            $this->confidenceScore
        );
    }
}
