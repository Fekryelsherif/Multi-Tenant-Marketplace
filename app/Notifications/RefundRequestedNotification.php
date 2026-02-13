<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class RefundRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
        $this->queue = null; // استخدم default queue
    }

    public function via($notifiable)
    {
        return ['database', 'mail', 'broadcast'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'order_id' => $this->order->id,
            'message' => 'Refund requested for Order #' . $this->order->id
        ];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Refund Requested')
            ->line('A refund has been requested for Order #' . $this->order->id)
            ->action('View Order', url('/orders/' . $this->order->id));
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'order_id' => $this->order->id,
            'message' => 'Refund requested for Order #' . $this->order->id
        ]);
    }
}
