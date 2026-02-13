<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Contracts\Queue\ShouldQueue;

class TenantAdminRegisteredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $admin;

    public function __construct($admin)
    {
        $this->admin = $admin;
    }

    public function via($notifiable)
    {
        return ['mail', 'database', 'broadcast'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Tenant Admin Registered')
            ->line("Admin: {$this->admin->email}");
    }

    public function toDatabase($notifiable)
    {
        return [
            'admin_id' => $this->admin->id,
            'email' => $this->admin->email,
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'admin_id' => $this->admin->id,
            'email' => $this->admin->email,
        ]);
    }
}
