<?php

namespace App\Providers;

use App\Events\OrderCreated;
use App\Events\OrderPaid;
use App\Events\OrderPaidOffline;
use App\Events\OrderRefundProcessed;
use App\Events\OrderRefundRequested;
use App\Events\PaymentCompleted;
use App\Events\SubscriptionUpdated;
use App\Events\SupportTicketCreated;
use App\Events\TenantAdminRegistered;
use App\Events\TenantRegistered;
use App\Listeners\HandlePaymentCompleted;
use App\Listeners\NotifyRefundRequest;
use App\Listeners\SendOrderCreatedNotifications;
use App\Listeners\SendOrderPaidNotifications;
use App\Listeners\SendOrderPaidOfflineNotifications;
use App\Listeners\SendOrderRefundProcessedNotifications;
use App\Listeners\SendOrderRefundRequestedNotifications;
use App\Listeners\SendRefundNotifications;
use App\Listeners\SendSupportNotifications;
use App\Listeners\SendTenantNotifications as ListenersSendTenantNotifications;
use App\Listeners\SendTenantNotifications;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [

        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        TenantRegistered::class => [
            SendTenantNotifications::class,
        ],

        TenantAdminRegistered::class => [
            SendTenantNotifications::class,
        ],

        SubscriptionUpdated::class => [
            SendTenantNotifications::class,
        ],

        OrderCreated::class => [
            SendOrderCreatedNotifications::class,
        ],

       OrderRefundProcessed::class => [
           SendRefundNotifications::class,
       ],

        OrderRefundProcessed::class => [
            NotifyRefundRequest::class,
     ],

        OrderPaidOffline::class => [
            SendOrderPaidOfflineNotifications::class,
        ],

        OrderPaid::class => [
            SendOrderPaidNotifications::class,
        ],

        PaymentCompleted::class => [
            HandlePaymentCompleted::class,
       ],

        SupportTicketCreated::class => [
            SendSupportNotifications::class,
        ],

];


    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
