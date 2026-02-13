<?php
namespace App\Listeners;

use App\Events\OrderRefundProcessed;
use App\Models\User;
use App\Notifications\RefundProcessedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Notification;

class SendRefundNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(OrderRefundProcessed $event)
    {
        $order = $event->order;
        $customer = $order->customer;
        $provider = $order->provider;
        $tenantAdmins = User::where('type','tenant_admin')->where('tenant_id',$order->tenant_id)->get();
        $superAdmins = User::where('type','super_admin')->get();

        $users = collect()
            ->push($customer)
            ->push($provider)
            ->merge($tenantAdmins)
            ->merge($superAdmins)
            ->filter()                   
            ->unique('id');
        Notification::send($users, new RefundProcessedNotification($order));
    }
}
