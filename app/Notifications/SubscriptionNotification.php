<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Contracts\Queue\ShouldQueue;

class SubscriptionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $subscription;
    public $action;

    public function __construct($subscription, $action)
    {
        $this->subscription = $subscription;
        $this->action = $action;
    }

    public function via($notifiable)
    {
        return ['mail', 'database', 'broadcast'];
    }

    public function toMail($notifiable)
    {
        $titles = [
            'renew'   => 'Subscription Renewed',
            'cancel'  => 'Subscription Cancelled',
            'paid'    => 'Subscription Payment Completed',
        ];

        $title = $titles[$this->action] ?? 'Subscription Update';
        return (new MailMessage)
            ->subject($title)
            ->line("Subscription ID: {$this->subscription->id}")
            ->line("Action: {$this->action}");
    }

    public function toDatabase($notifiable)
    {
        return [
            'subscription_id' => $this->subscription->id,
            'action' => $this->action,
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'subscription_id' => $this->subscription->id,
            'action' => $this->action,
        ]);
    }
}
