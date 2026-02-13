<?php

namespace App\Listeners;

use App\Events\SubscriptionReminderEvent;
use App\Models\User;
use App\Notifications\SubscriptionReminderNotification;
use Illuminate\Support\Facades\Notification;

class SendReminderNotification
{
    public function handle(SubscriptionReminderEvent $event): void
    {
        $tenantAdmin = $event->subscription->tenant->admin;
        $superAdmins = User::where('type', 'super_admin')->get();

        $recipients = collect();
        if ($tenantAdmin) $recipients->push($tenantAdmin);
        $recipients = $recipients->merge($superAdmins);

        Notification::send($recipients, new SubscriptionReminderNotification($event->subscription));
        $event->subscription->update([
            'reminder_sent_at' => now(),
            'grace_end_date' => $event->subscription->end_date->copy()->addDays(5),
        ]);
    }
}
