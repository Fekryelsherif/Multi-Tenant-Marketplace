<?php

namespace App\Listeners;

use App\Events\OrderPaidOffline;
use App\Models\User;
use App\Notifications\OrderPaidOfflineNotification;

class SendOrderPaidOfflineNotifications
{
   public function handle(OrderPaidOffline $event)
{
    $order = $event->order;

    $recipients = collect([
        $order->provider,
        $order->tenant->admin,
    ])->push(...User::where('type', 'super_admin')->get()) // ... علشان يفك الـ collection
      ->filter(); // يشيل أي null

    foreach ($recipients as $recipient) {
        $recipient->notify(new OrderPaidOfflineNotification($order));
    }
}
}
