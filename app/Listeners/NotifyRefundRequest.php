<?php

namespace App\Listeners;

use App\Events\OrderRefundRequested;
use App\Models\User;
use App\Notifications\RefundRequestedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Notification;

class NotifyRefundRequest implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(OrderRefundRequested $event)
    {
        $order = $event->order;

        $provider = $order->provider;
        $tenantAdmins = User::where('type', 'tenant_admin')
            ->where('tenant_id', $order->tenant_id)
            ->get();
        $superAdmins = User::where('type', 'super_admin')->get();

         $users = collect()
            ->push($provider)
            ->merge($tenantAdmins)
            ->merge($superAdmins)
            ->filter()
            ->unique('id');

        Notification::send($users, new RefundRequestedNotification($order));
    }
}
