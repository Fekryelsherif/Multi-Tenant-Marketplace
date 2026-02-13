<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Notifications\OrderPaidNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\User;

class SendOrderPaidNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(OrderPaid $event)
    {
        $order = $event->order;
        $tenant = $order->tenant;
        $customer = $order->customer;

        $superAdmins = User::where('type', 'super_admin')->get();
        $tenantAdmins = User::where('type', 'tenant_admin')->where('tenant_id', $tenant->id)->get();

        $usersToNotify = $superAdmins->merge([$customer])->merge($tenantAdmins)->unique('id');

        foreach ($usersToNotify as $user) {
            $user->notify(new OrderPaidNotification($order));
        }
    }
}
