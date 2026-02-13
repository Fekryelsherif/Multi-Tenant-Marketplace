<?php

namespace App\Services;

use App\Events\OrderPaidOffline;
use App\Events\PaymentCompleted;
use App\Events\SubscriptionUpdated;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\OfflinePayment;
use App\Repositories\Contracts\OfflinePaymentRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\TenantSubscriptionRepositoryInterface;
use App\Services\CouponUsageService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class OfflinePaymentService
{
    public function __construct(
        protected WalletService $walletService,
        protected OfflinePaymentRepositoryInterface $offlineRepo,
        protected TenantSubscriptionRepositoryInterface $subscriptionRepo,
        protected OrderRepositoryInterface $orderRepo,
        protected CouponUsageService $couponUsageService
    ) {}

    public function createRequest(array $payload): OfflinePayment
    {
        if (!empty($payload['order_id']) && !empty($payload['tenant_subscription_id'])) {
            throw new Exception("You cannot send both order_id and tenant_subscription_id together.");
        }

        return $this->offlineRepo->create([
            'tenant_id'              => $payload['tenant_id'],
            'tenant_subscription_id' => $payload['tenant_subscription_id'] ?? null,
            'order_id'               => $payload['order_id'] ?? null,
            'requested_by'           => $payload['requested_by'],
            'phone'                  => $payload['phone'],
            'whatsapp'               => $payload['whatsapp'] ?? null,
            'notes'                  => $payload['notes'] ?? null,
            'status'                 => 'pending',
        ]);
    }

    public function ordersIndex()
    {
        return $this->offlineRepo->query()
            ->where('status', 'pending')
            ->whereNotNull('order_id')
            ->get();
    }

    public function subscriptionsIndex()
    {
        return $this->offlineRepo->query()
            ->where('status', 'pending')
            ->whereNotNull('tenant_subscription_id')
            ->get();
    }

    public function markAsPaid(OfflinePayment $offline, array $adminData): OfflinePayment
    {
        return DB::transaction(function () use ($offline, $adminData) {

            $offline = $this->offlineRepo->update($offline, [
                'status'     => 'paid',
                'paid_at'    => now(),
                'admin_data' => array_merge($offline->admin_data ?? [], [
                    'marked_by'  => $adminData['admin_id'],
                    'admin_note' => $adminData['admin_note'] ?? null,
                    'marked_at'  => now()->toDateTimeString(),
                ]),
            ]);

            if ($offline->tenant_subscription_id) {
                $this->handleSubscriptionPayment($offline);
            }

            if ($offline->order_id) {
                $order = $this->orderRepo->find($offline->order_id);
                $this->handleOrderPayment($offline, $order);
                $this->walletService->recordOrderPayment($order);
            }

            return $offline;
        });
    }

    private function handleSubscriptionPayment(OfflinePayment $offline): void
    {
        $subscription = $this->subscriptionRepo->find($offline->tenant_subscription_id);

        if (!$subscription) {
            throw new Exception("Tenant Subscription not found.");
        }

        $start = now();
        $end   = $start->copy()->addDays($subscription->plan->duration_in_days);

        $this->subscriptionRepo->update($subscription, [
            'status'         => 'active',
            'payment_status' => 'paid',
            'start_date'     => $start,
            'end_date'       => $end,
            'payment_data'   => [
                'offline_request_id' => $offline->id,
                'paid_at'            => now(),
            ],
        ]);

        event(new SubscriptionUpdated($subscription, 'paid'));

        event(new PaymentCompleted(
            referenceId:   $subscription->id,
            referenceType: 'subscription',
            amount:        $subscription->plan->price ?? 0.0,
            tenantId:      $subscription->tenant_id,
            initiatorId:   $offline->requested_by,
            initiatorType: 'tenant_admin',
            metadata:      ['offline_request_id' => $offline->id]
        ));
    }

    private function handleOrderPayment(OfflinePayment $offline, $order): void
    {
        if (!$order) {
            throw new Exception("Order not found.");
        }

        $this->orderRepo->update($order, [
            'payment_status' => 'paid',
            'status'         => 'paid',
            'paid_at'        => now(),
            'payment_data'   => [
                'offline_request_id' => $offline->id,
                'paid_at'            => now(),
            ],
        ]);

        if ($order->discount > 0) {
            $this->couponUsageService->consumeCouponForOrder($order);
        }

        event(new OrderPaidOffline($order));

        event(new PaymentCompleted(
            referenceId:   $order->id,
            referenceType: 'order',
            amount:        $order->total_amount,
            tenantId:      $order->tenant_id,
            initiatorId:   $offline->requested_by,
            initiatorType: 'customer',
            metadata:      ['offline_request_id' => $offline->id]
        ));
    }
}
