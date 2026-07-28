<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TradingNotification extends Notification
{
    use Queueable;

    protected $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable)
    {
        $title = $this->data['title'] ?? 'Trading Notification';
        $message = $this->data['message'] ?? '';
        $type = $this->data['type'] ?? 'info';
        
        $mail = (new MailMessage)
            ->from('no-reply@yourtos.online', 'Trading OS')
            ->subject($title);
        
        // Style based on type
        if ($type === 'success' || $type === 'trade') {
            $mail->success();
        } elseif ($type === 'error') {
            $mail->error();
        } elseif ($type === 'warning') {
            $mail->warning();
        }
        
        $mail->greeting("Hello {$notifiable->name}!")
             ->line($message);
        
        // Add trade details if available
        if (isset($this->data['data']['trade_id'])) {
            $mail->action('View Trade Details', url('/trades/' . $this->data['data']['trade_id']));
        }
        
        $mail->line('Thank you for using Trading Operating System!');
        
        return $mail;
    }

    public function toArray($notifiable)
    {
        return $this->data;
    }
}
