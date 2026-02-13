<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Contracts\Queue\ShouldQueue;

class TenantRegisteredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $tenant;
    public $subscription;

    public function __construct($tenant, $subscription)
    {
        $this->tenant = $tenant;
        $this->subscription = $subscription;
    }

    public function via($notifiable)
    {
        return ['mail', 'database', 'broadcast'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('New Tenant Registered')
            ->line("Tenant: {$this->tenant->name}")
            ->line("Subscription ID: {$this->subscription->id}");
    }

    public function toDatabase($notifiable)
    {
        return [
            'tenant_id' => $this->tenant->id,
            'subscription_id' => $this->subscription->id,
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'tenant_id' => $this->tenant->id,
            'subscription_id' => $this->subscription->id,
        ]);
    }
}
