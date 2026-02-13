<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;

class RefundProcessedNotification extends Notification
{
    use Queueable;

    protected Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function via($notifiable)
    {
        return ['database','mail','broadcast'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'order_id' => $this->order->id,
            'message' => 'Order refunded',
            'total' => $this->order->total_amount,
        ];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Order Refunded')
            ->line("Order #{$this->order->id} has been refunded.")
            ->action('View Order', url("/orders/{$this->order->id}"));
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'order_id' => $this->order->id,
            'message' => 'Order refunded',
        ]);
    }
}
