<?php

namespace App\Console\Commands;

use App\Models\TenantSubscription;
use App\Models\User;
use App\Notifications\SubscriptionReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class CheckExpiringSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-expiring-subscriptions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
   // app/Console/Commands/CheckExpiringSubscriptions.php
    public function handle()
    {
        $subscriptions = TenantSubscription::where('status', 'active')
            ->whereDate('end_date', '<=', now()->addDays(3))
            ->whereNull('reminder_sent_at')
            ->get();

        foreach ($subscriptions as $subscription) {
            $tenantAdmin = $subscription->tenant->admin;
            $superAdmins = User::where('type', 'super_admin')->get();

            $recipients = collect();
            if ($tenantAdmin) $recipients->push($tenantAdmin);
            $recipients = $recipients->merge($superAdmins);

            Notification::send($recipients, new SubscriptionReminderNotification($subscription));

            $subscription->update(['reminder_sent_at' => now()]);
        }

    }

}
