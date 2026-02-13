<?php

namespace App\Listeners;

use App\Events\PaymentCompleted;
use App\Models\User;
use App\Notifications\InvoiceCreatedNotification;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\TenantSubscriptionRepositoryInterface;
use App\Services\InvoiceService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandlePaymentCompleted implements ShouldQueue
{
    public $queue = 'invoices';

    public function __construct(
        protected InvoiceService $invoiceService,
        protected OrderRepositoryInterface $orderRepo,
        protected TenantSubscriptionRepositoryInterface $subRepo
    ) {}

    public function handle(PaymentCompleted $event)
    {
        Log::info("🔥 PaymentCompleted RECEIVED", [
        'event' => $event
    ]);

        $refType = $event->referenceType;
        $refId = $event->referenceId;


        if ($refType === 'order') {
            $order = $this->orderRepo->find($refId);
            if (!$order) return;

            $invoice = $this->invoiceService->createInvoiceForOrder([
                'tenant_id' => $order->tenant_id,
                'order_id' => $order->id,
                'amount' => $event->amount,
                'currency' => $order->currency ?? 'EGP',
                'metadata' => ['source' => 'payment_completed'],
                'created_by' => $event->initiatorId,
            ]);

            Log::info("🔥 PaymentCompleted listener fired", [
    'ref_type' => $event->referenceType,
    'ref_id'  => $event->referenceId,
    'amount'  => $event->amount,
]);

            $this->notifyUsers($order, $invoice);
            return;
        }

        if (in_array($refType, ['subscription','renewal'])) {

            $sub = $this->subRepo->find($refId);
            if (!$sub) return;

            $invoice = $this->invoiceService->createInvoiceForSubscription([
                'tenant_id' => $sub->tenant_id,
                'subscription_id' => $sub->id,
                'type' => $refType,
                'amount' => $event->amount,
                'metadata' => ['source' => 'payment_completed'],
                'created_by' => $event->initiatorId,
            ]);

            $this->notifySubscriptionUsers($sub, $invoice);
        }
    }

    protected function notifyUsers($order, $invoice)
    {
        $users = collect([
            $order->customer,
            $order->provider,
        ])->filter();

        $tenantAdmins = User::where('type','tenant_admin')->where('tenant_id',$order->tenant_id)->get();
        $superAdmins = User::where('type','super_admin')->get();

        $users = $users->merge($tenantAdmins)->merge($superAdmins)->unique('id');

        foreach ($users as $user) {
            $user->notify(new InvoiceCreatedNotification($invoice));
        }
    }

    protected function notifySubscriptionUsers($sub, $invoice)
    {
        $admins = User::where('type','tenant_admin')->where('tenant_id',$sub->tenant_id)->get();
        $super = User::where('type','super_admin')->get();
        $creator = User::find($invoice->created_by);

        $users = collect($admins)->merge($super)->push($creator)->unique('id');

        foreach ($users as $user) {
            $user->notify(new InvoiceCreatedNotification($invoice));
        }
    }
}
