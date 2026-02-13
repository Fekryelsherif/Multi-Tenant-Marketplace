<?php

namespace App\Listeners;
use App\Events\SubscriptionUpdated;
use App\Events\TenantAdminRegistered;
use App\Events\TenantRegistered;
use App\Models\User;
use App\Notifications\SubscriptionNotification;
use App\Notifications\TenantAdminRegisteredNotification;
use App\Notifications\TenantRegisteredNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class SendTenantNotifications implements ShouldQueue
{
    public function handle($event)
    {
         $superAdmins = User::where('type', 'super_admin')->get();

        if ($event instanceof TenantRegistered) {
            Notification::send($superAdmins, new TenantRegisteredNotification($event->tenant, $event->subscription));
        }

        if ($event instanceof TenantAdminRegistered) {
            $tenantAdmin = $event->admin;
            Notification::send($superAdmins->merge(collect([$tenantAdmin])), new TenantAdminRegisteredNotification($tenantAdmin));
        }

        if ($event instanceof SubscriptionUpdated) {
            $tenantAdmin = $event->subscription->tenant->admin;
            $recipients = collect();
            if ($tenantAdmin) $recipients->push($tenantAdmin);
            $recipients = $recipients->merge($superAdmins);

            Notification::send($recipients, new SubscriptionNotification($event->subscription, $event->action));
        }
    }
}