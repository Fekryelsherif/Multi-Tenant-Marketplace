<?php

namespace App\Console;

use App\Http\Controllers\Api\Customer\OrderWebhookController;
use App\Services\TenantRegistrationService;
use App\Services\WalletService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->call(function () {
            $tenantService = app(TenantRegistrationService::class);
            $tenantService->sendExpiringReminders();
        })->daily();

        $schedule->call(function () {
            $tenantService = app(TenantRegistrationService::class);
            $tenantService->expireSubscriptions();
        })->daily();


        // $schedule->call(function () {
        //   app(WalletService::class)->releasePendingTransactions();
        // })->daily();


        $schedule->call(function () {
          app(WalletService::class)->releasePendingTransactions();
        })->everyMinute();


       // $schedule->command('subscriptions:check-expiring')->daily();
       // في App\Console\Kernel.php
     //$schedule->call(new PollPendingPayments)->everyFiveMinutes();

    //  $schedule->call(function () {
    //         $manuallywebhook = app(OrderWebhookController::class);
    //         $manuallywebhook->pollPendingPayments();
    //     })->daily();

    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
