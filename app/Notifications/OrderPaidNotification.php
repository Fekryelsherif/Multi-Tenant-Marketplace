<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;

class OrderPaidNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function via($notifiable)
    {
        return [ 'mail', 'database', 'broadcast'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject("Order #{$this->order->id} Paid")
            ->greeting("Hello {$notifiable->name},")
            ->line("Order #{$this->order->id} has been successfully paid.")
            ->action('View Order', url("/orders/{$this->order->id}"))
            ->line('Thank you for using our marketplace.');
    }

    public function toDatabase($notifiable)
    {
        return [
            'order_id' => $this->order->id,
            'tenant_id' => $this->order->tenant_id,
            'message' => "Order #{$this->order->id} has been successfully paid.",
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'order_id' => $this->order->id,
            'tenant_id' => $this->order->tenant_id,
            'message' => "Order #{$this->order->id} has been successfully paid.",
        ]);
    }
}