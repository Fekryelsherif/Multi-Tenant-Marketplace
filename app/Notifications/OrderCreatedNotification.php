<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;

class OrderCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via($notifiable)
    {
        return ['mail', 'database', 'broadcast'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject("New Order #{$this->order->id}")
            ->line("A new order has been created.")
            ->line("Total: {$this->order->final_total}")
            ->action('View Order', url("/dashboard/orders/{$this->order->id}"));
    }

    public function toDatabase($notifiable)
    {
        return [
            'order_id' => $this->order->id,
            'tenant_id' => $this->order->tenant_id,
            'customer_id' => $this->order->customer_id,
            'message' => "New order created",
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'order_id' => $this->order->id,
            'message' => "New order received",
        ]);
    }
}