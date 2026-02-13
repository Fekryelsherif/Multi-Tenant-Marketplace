<?php

namespace App\Notifications;

use App\Models\TenantSubscription;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;

class SubscriptionReminderNotification extends Notification
{
    protected TenantSubscription $subscription;

    public function __construct(TenantSubscription $subscription)
    {
        $this->subscription = $subscription;
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'message' => "Your subscription will expire in 3 days.",
            'subscription_id' => $this->subscription->id,
            'status' => 'pending'
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'message' => "Your subscription will expire in 3 days.",
            'subscription_id' => $this->subscription->id,
            'status' => 'pending'
        ]);
    }
}