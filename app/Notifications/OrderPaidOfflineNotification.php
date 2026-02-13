<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;

class OrderPaidOfflineNotification extends Notification
{
    use Queueable;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function via($notifiable)
    {
        return ['mail', 'database', 'broadcast'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Order Paid Offline')
            ->line('An order has been marked as paid offline.')
            ->line('Order ID: ' . $this->order->id);
    }

    public function toDatabase($notifiable)
    {
        return [
            'order_id' => $this->order->id,
            'amount' => $this->order->amount,
            'status' => 'paid_offline',
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'order_id' => $this->order->id,
            'amount' => $this->order->amount,
            'status' => 'paid_offline',
        ]);
    }
}