<?php

namespace App\Services;

use App\Events\OrderPaidOffline;
use App\Events\PaymentCompleted;
use App\Events\SubscriptionUpdated;
use App\Models\CouponUsage;
use App\Models\OfflinePayment;
use App\Models\Order;
use App\Models\TenantSubscription;
use App\Repositories\Contracts\OfflinePaymentRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\TenantSubscriptionRepositoryInterface;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Offline (manual) payments.
 *
 * Idempotency / safety:
 *  - createRequest returns the existing pending request for the same
 *    order/subscription instead of stacking duplicates, and snapshots the
 *    amount + EGP currency from the order total / plan price;
 *  - markAsPaid locks the offline row (and the order/subscription): a
 *    repeat call on an already-paid request returns it unchanged, with no
 *    second wallet credit, coupon consumption, subscription extension or
 *    event. Rejected/cancelled/refunded requests cannot be marked paid,
 *    and an order/subscription already paid through another channel is a
 *    conflict instead of a double credit.
 */
class OfflinePaymentService
{
    public function __construct(
        protected WalletService $walletService,
        protected OfflinePaymentRepositoryInterface $offlineRepo,
        protected TenantSubscriptionRepositoryInterface $subscriptionRepo,
        protected OrderRepositoryInterface $orderRepo,
        protected CouponUsageService $couponUsageService
    ) {
    }

    public function createRequest(array $payload): OfflinePayment
    {
        $orderId = ! empty($payload['order_id']) ? (int) $payload['order_id'] : null;
        $subscriptionId = ! empty($payload['tenant_subscription_id']) ? (int) $payload['tenant_subscription_id'] : null;

        if (($orderId === null) === ($subscriptionId === null)) {
            throw new InvalidArgumentException('Send exactly one of order_id or tenant_subscription_id.');
        }

        return PaymentService::withTenantContext((int) $payload['tenant_id'], fn () => DB::transaction(function () use ($payload, $orderId, $subscriptionId) {
            if ($orderId !== null) {
                $order = Order::withoutGlobalScopes()->whereKey($orderId)->lockForUpdate()->first();

                if (! $order) {
                    throw new InvalidArgumentException('Order not found.');
                }

                if ((int) $order->tenant_id !== (int) $payload['tenant_id']) {
                    throw new InvalidArgumentException('Order does not belong to the given tenant.');
                }

                if ($order->payment_status === 'paid' || in_array($order->status, ['paid', 'completed', 'cancelled', 'refunded'], true)) {
                    throw new RuntimeException('Order is not payable.');
                }

                $amount = $order->total_amount;
            } else {
                $subscription = TenantSubscription::withoutGlobalScopes()->with('plan')
                    ->whereKey($subscriptionId)
                    ->lockForUpdate()
                    ->first();

                if (! $subscription) {
                    throw new InvalidArgumentException('Subscription not found.');
                }

                if ((int) $subscription->tenant_id !== (int) $payload['tenant_id']) {
                    throw new InvalidArgumentException('Subscription does not belong to the given tenant.');
                }

                if (($subscription->payment_status === 'paid' && $subscription->status === 'active')
                    || $subscription->status === 'cancelled') {
                    throw new RuntimeException('Subscription is not payable.');
                }

                $amount = $subscription->plan?->price ?? 0;
            }

            $existing = OfflinePayment::withoutGlobalScopes()
                ->where('status', 'pending')
                ->when($orderId !== null, fn ($q) => $q->where('order_id', $orderId))
                ->when($subscriptionId !== null, fn ($q) => $q->where('tenant_subscription_id', $subscriptionId))
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($existing) {
                return $existing;
            }

            // forceFill: requested_by/amount/currency are not in the model
            // $fillable list and were previously dropped silently.
            $offline = new OfflinePayment();
            $offline->forceFill([
                'tenant_id' => $payload['tenant_id'],
                'tenant_subscription_id' => $subscriptionId,
                'order_id' => $orderId,
                'requested_by' => $payload['requested_by'] ?? null,
                'amount' => $amount,
                'currency' => 'EGP',
                'phone' => $payload['phone'],
                'whatsapp' => $payload['whatsapp'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'status' => 'pending',
            ])->save();

            return $offline;
        }));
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
        return PaymentService::withTenantContext((int) $offline->tenant_id, fn () => DB::transaction(function () use ($offline, $adminData) {
            $offline = OfflinePayment::withoutGlobalScopes()->whereKey($offline->id)->lockForUpdate()->firstOrFail();

            if ($offline->status === 'paid') {
                return $offline;
            }

            if (in_array($offline->status, ['rejected', 'cancelled', 'refunded'], true)) {
                throw new RuntimeException("Offline payment request is {$offline->status} and cannot be marked paid.");
            }

            if ($offline->tenant_subscription_id) {
                $this->handleSubscriptionPayment($offline);
            } elseif ($offline->order_id) {
                $this->handleOrderPayment($offline);
            } else {
                throw new RuntimeException('Offline payment request has no order or subscription reference.');
            }

            $admin = $this->decodeJson($offline->admin_data ?? null);

            $offline->forceFill([
                'status' => 'paid',
                'paid_at' => now(),
                'currency' => 'EGP',
                // admin_data has no array cast on the model: store JSON text.
                'admin_data' => json_encode(array_merge($admin, [
                    'marked_by' => $adminData['admin_id'] ?? null,
                    'admin_note' => $adminData['admin_note'] ?? null,
                    'admin_reference' => $adminData['admin_reference'] ?? null,
                    'marked_at' => now()->toDateTimeString(),
                ])),
            ])->save();

            return $offline->refresh();
        }));
    }

    private function handleSubscriptionPayment(OfflinePayment $offline): void
    {
        $subscription = TenantSubscription::withoutGlobalScopes()->with('plan')
            ->whereKey($offline->tenant_subscription_id)
            ->lockForUpdate()
            ->first();

        if (! $subscription) {
            throw new RuntimeException('Tenant Subscription not found.');
        }

        if ((int) $subscription->tenant_id !== (int) $offline->tenant_id) {
            throw new RuntimeException('Offline payment tenant does not match the subscription tenant.');
        }

        if ($subscription->payment_status === 'paid' && $subscription->status === 'active') {
            throw new RuntimeException('Subscription is already paid through another payment.');
        }

        if ($subscription->status === 'cancelled') {
            throw new RuntimeException('Subscription is not payable.');
        }

        $start = now();
        $end = $start->copy()->addDays((int) ($subscription->plan->duration_in_days ?? 0));
        $existingData = is_array($subscription->payment_data) ? $subscription->payment_data : [];
        unset($existingData['client_secret'], $existingData['payment_data']);

        $subscription->forceFill([
            'status' => 'active',
            'payment_status' => 'paid',
            'payment_method' => 'offline',
            'start_date' => $start,
            'end_date' => $end,
            'payment_data' => array_merge($existingData, [
                'offline_request_id' => $offline->id,
                'currency' => 'EGP',
                'amount' => (float) ($offline->amount ?? $subscription->plan->price ?? 0),
                'paid_at' => now()->toDateTimeString(),
            ]),
        ])->save();

        DB::afterCommit(function () use ($offline, $subscription) {
            event(new SubscriptionUpdated($subscription, 'paid'));
            event(new PaymentCompleted(
                referenceId: $subscription->id,
                referenceType: 'subscription',
                amount: (float) ($subscription->plan->price ?? 0),
                tenantId: $subscription->tenant_id,
                initiatorId: $offline->requested_by,
                initiatorType: 'tenant_admin',
                metadata: ['offline_request_id' => $offline->id, 'currency' => 'EGP']
            ));
        });
    }

    private function handleOrderPayment(OfflinePayment $offline): void
    {
        $order = Order::withoutGlobalScopes()
            ->whereKey($offline->order_id)
            ->lockForUpdate()
            ->first();

        if (! $order) {
            throw new RuntimeException('Order not found.');
        }

        if ((int) $order->tenant_id !== (int) $offline->tenant_id) {
            throw new RuntimeException('Offline payment tenant does not match the order tenant.');
        }

        if ($order->payment_status === 'paid' || in_array($order->status, ['paid', 'completed'], true)) {
            throw new RuntimeException('Order is already paid through another payment.');
        }

        if (in_array($order->status, ['cancelled', 'refunded'], true) || $order->payment_status === 'refunded') {
            throw new RuntimeException('Order is not payable.');
        }

        $orderData = $this->decodeJson($order->payment_data ?? null);

        $order->forceFill([
            'payment_status' => 'paid',
            'payment_method' => 'offline',
            'status' => 'paid',
            'paid_at' => now(),
            'payment_data' => json_encode(array_merge($orderData, [
                'offline_request_id' => $offline->id,
                'currency' => 'EGP',
                'amount' => (float) $order->total_amount,
                'paid_at' => now()->toDateTimeString(),
            ])),
        ])->save();

        if ((float) ($order->discount ?? 0) > 0
            && ! CouponUsage::where('order_id', $order->id)->exists()) {
            $this->couponUsageService->consumeCouponForOrder($order);
        }

        $this->walletService->recordOrderPayment($order);

        DB::afterCommit(function () use ($offline, $order) {
            event(new OrderPaidOffline($order));
            event(new PaymentCompleted(
                referenceId: $order->id,
                referenceType: 'order',
                amount: (float) $order->total_amount,
                tenantId: $order->tenant_id,
                initiatorId: $offline->requested_by,
                initiatorType: 'customer',
                metadata: ['offline_request_id' => $offline->id, 'currency' => 'EGP']
            ));
        });
    }

    private function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
