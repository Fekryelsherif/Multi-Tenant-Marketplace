<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Notifications\OrderCreatedNotification;

class SendOrderCreatedNotifications
{
    public function handle(OrderCreated $event)
    {
        $order = $event->order;

        $tenantAdmin = $order->tenant->admin;
        $provider = $order->provider;

        if ($tenantAdmin) {
            $tenantAdmin->notify(new OrderCreatedNotification($order));
        }

        if ($provider) {
            $provider->notify(new OrderCreatedNotification($order));
        }
    }
}
