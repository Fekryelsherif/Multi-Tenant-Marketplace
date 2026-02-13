<?php

namespace App\Listeners;

use App\Events\SubscriptionExpiredEvent;
use App\Models\User;
use App\Notifications\SubscriptionExpiredNotification;
use Illuminate\Support\Facades\Notification;

class SendExpiredNotification
{
    public function handle(SubscriptionExpiredEvent $event): void
    {
        $tenantAdmin = $event->subscription->tenant->admin;
        $superAdmin = User::where('type', 'super_admin')->get();

        $recipients = collect();
        if ($tenantAdmin) $recipients->push($tenantAdmin);
        $recipients = $recipients->merge($superAdmin);


        Notification::send($recipients, new SubscriptionExpiredNotification($event->subscription));
    }
}
