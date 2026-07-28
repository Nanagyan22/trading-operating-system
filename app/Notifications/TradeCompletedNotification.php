<?php

// app/Notifications/TradeCompletedNotification.php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\NotificationSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TradeCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $tradeData  Snapshot of the completed trade
     */
    public function __construct(
        private readonly array $tradeData,
    ) {}

    /**
     * Determine which channels to deliver on based on user preferences.
     *
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        $setting = NotificationSetting::where('user_id', $notifiable->id)
            ->where('alert_type', 'trade_completed')
            ->first();

        $channels = [];

        // Always store in DB for the Inbox if via_web is on
        // (or if no setting exists yet — default to web)
        if ($setting === null || $setting->via_web) {
            $channels[] = 'database';
        }

        if ($setting?->via_email) {
            $channels[] = 'mail';
        }

        // GUARDRAIL: exact channel string for TxtConnectSmsChannel
        if ($setting?->via_sms) {
            $channels[] = 'txt-connect-sms';
        }

        return $channels ?: ['database'];
    }

    /**
     * Database / web inbox payload.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(mixed $notifiable): array
    {
        $status = $this->tradeData['status']   ?? 'unknown';
        $asset  = $this->tradeData['asset']    ?? '—';       // GUARDRAIL: asset
        $pl     = $this->tradeData['profit_loss'] ?? 0;      // GUARDRAIL: profit_loss
        $stake  = $this->tradeData['stake_amount'] ?? 0;     // GUARDRAIL: stake_amount

        return [
            'type'         => 'trade_completed',
            'title'        => "Trade {$status}: {$asset}",
            'message'      => sprintf(
                'Your %s trade on %s closed with P&L: %s$%s (Stake: $%s)',
                strtoupper($status),
                $asset,
                $pl >= 0 ? '+' : '-',
                number_format(abs((float) $pl), 2),
                number_format((float) $stake, 2)
            ),
            'icon'         => match($status) {
                'won'  => '✅',
                'lost' => '❌',
                'tie'  => '🟡',
                default => '📊',
            },
            'color'        => match($status) {
                'won'  => 'emerald',
                'lost' => 'red',
                default => 'yellow',
            },
            'trade_data'   => $this->tradeData,
        ];
    }

    /**
     * Email delivery.
     */
    public function toMail(mixed $notifiable): MailMessage
    {
        $asset  = $this->tradeData['asset']    ?? '—';
        $pl     = (float) ($this->tradeData['profit_loss']  ?? 0);
        $status = $this->tradeData['status']   ?? 'unknown';

        return (new MailMessage())
            ->subject("Trade {$status}: {$asset}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your trade on **{$asset}** has been closed.")
            ->line("Result: **" . strtoupper($status) . "**")
            ->line("P&L: " . ($pl >= 0 ? '+$' : '-$') . number_format(abs($pl), 2))
            ->action('View Dashboard', route('dashboard.index'))
            ->line('Thank you for using the Trading Operations Platform.');
    }

    /**
     * SMS delivery via TxtConnectSmsChannel.
     * Must return a plain string.
     */
    public function toTxtConnect(mixed $notifiable): string
    {
        $asset  = $this->tradeData['asset']    ?? '—';
        $status = strtoupper($this->tradeData['status'] ?? 'CLOSED');
        $pl     = (float) ($this->tradeData['profit_loss'] ?? 0);

        return sprintf(
            '[TradingBot] Trade %s: %s | P&L: %s$%s',
            $status,
            $asset,
            $pl >= 0 ? '+' : '-',
            number_format(abs($pl), 2)
        );
    }
}
