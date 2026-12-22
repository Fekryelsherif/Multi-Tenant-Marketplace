<?php

namespace App\Services;

use App\Events\OrderRefundProcessed;
use App\Events\OrderRefundRequested;
use App\Models\Order;
use App\Models\Payment;
use App\Repositories\Contracts\InvoiceRepositoryInterface;
use App\Repositories\Contracts\OrderItemRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\WalletTransactionRepositoryInterface;
use App\Services\Payments\PaymentService;
use App\Services\Payments\StripeAdapter;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Order refunds.
 *
 * State machine on orders.refund_status:
 *   none -> requested -> processing -> refunded
 *                                  \-> failed (retryable)
 *
 * Guarantees:
 *  - requesting a refund no longer marks the order refunded (the old code
 *    set status=refunded on request, before any money moved);
 *  - processing is idempotent: an already-refunded order is returned as-is,
 *    with no second Stripe refund, wallet reversal, coupon rollback or
 *    event. The claim (processing) is taken under a row lock, and the
 *    Stripe refund uses a deterministic idempotency key, so a crash after
 *    Stripe succeeded but before finalizing still cannot refund twice;
 *  - order/item amounts are preserved (the old code zeroed total_amount,
 *    base_price and item prices, destroying the refund record);
 *  - when a succeeded Stripe PaymentIntent and a configured secret exist,
 *    a real Stripe Refund is created first and local bookkeeping only
 *    happens after it succeeds (or is pending at Stripe);
 *  - documented fallback: for offline-paid orders, or when no Stripe
 *    secret is configured, the refund is recorded locally as a manual
 *    refund (refund_request_data.gateway = "manual" with the reason) and
 *    the money must be returned outside Stripe. This keeps the demo
 *    usable without keys without silently pretending Stripe refunded.
 */
class RefundService
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepo,
        protected OrderItemRepositoryInterface $itemRepo,
        protected InvoiceRepositoryInterface $invoiceRepo,
        protected WalletTransactionRepositoryInterface $walletRepo,
        protected CouponUsageService $couponUsageService,
        protected ?StripeAdapter $stripe = null,
    ) {
        $this->stripe ??= new StripeAdapter();
    }

    public function requestRefund(Order $order, int $requesterId, array $payload = []): Order
    {
        return PaymentService::withTenantContext(
            (int) $order->tenant_id,
            fn () => $this->requestRefundInternal($order, $requesterId, $payload)
        );
    }

    private function requestRefundInternal(Order $order, int $requesterId, array $payload = []): Order
    {
        $alreadyRequested = false;

        $order = DB::transaction(function () use ($order, $requesterId, $payload, &$alreadyRequested) {
            $order = $this->lockOrder($order->id);

            if ($this->isRefunded($order)) {
                throw new RuntimeException('Order is already refunded.');
            }

            if (in_array($order->refund_status ?? 'none', ['requested', 'processing'], true)) {
                $alreadyRequested = true;

                return $order;
            }

            $this->assertRefundable($order);

            $data = $this->refundData($order);
            $data['request'] = [
                'requested_by' => $requesterId,
                'reason' => $payload['reason'] ?? null,
                'requested_at' => now()->toDateTimeString(),
            ];

            $order->forceFill([
                // status/payment_status stay "paid" until the refund is
                // actually processed; refund_status tracks the request.
                'refund_status' => 'requested',
                'refund_requested_at' => now(),
                'refund_amount' => $order->total_amount,
                'refund_currency' => 'EGP',
                'refund_request_data' => json_encode($data),
            ])->save();

            return $order;
        });

        if (! $alreadyRequested) {
            event(new OrderRefundRequested($order));
        }

        return $order->refresh();
    }

    public function processRefund(Order $order, int $actorId): Order
    {
        return PaymentService::withTenantContext(
            (int) $order->tenant_id,
            fn () => $this->processRefundInternal($order, $actorId)
        );
    }

    private function processRefundInternal(Order $order, int $actorId): Order
    {
        // Phase 1: claim the refund under lock.
        $claim = DB::transaction(function () use ($order, $actorId) {
            $order = $this->lockOrder($order->id);

            if ($this->isRefunded($order)) {
                return ['order' => $order, 'already_refunded' => true];
            }

            $this->assertRefundable($order, allowRequestedWithinWindow: true);

            $payment = Payment::withoutGlobalScopes()
                ->where('order_id', $order->id)
                ->where('payment_method', 'stripe')
                ->where('status', 'succeeded')
                ->whereNotNull('payment_intent_id')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            $data = $this->refundData($order);
            $data['processing'] = [
                'actor_id' => $actorId,
                'attempted_at' => now()->toDateTimeString(),
                'payment_id' => $payment?->id,
                'payment_intent_id' => $payment?->payment_intent_id,
            ];

            $order->forceFill([
                'refund_status' => 'processing',
                'refund_amount' => $order->total_amount,
                'refund_currency' => 'EGP',
                'refund_request_data' => json_encode($data),
            ])->save();

            return ['order' => $order, 'already_refunded' => false, 'payment' => $payment];
        });

        if ($claim['already_refunded']) {
            return $claim['order']->refresh();
        }

        $order = $claim['order'];
        $payment = $claim['payment'] ?? null;
        $amount = (float) $order->total_amount;
        $stripeRefundId = $order->stripe_refund_id;
        $gateway = 'manual';
        $fallbackReason = null;

        // Phase 2: move the money at Stripe when possible.
        if ($payment && StripeAdapter::isConfigured()) {
            try {
                $refund = $this->stripe->createRefund(
                    $payment->payment_intent_id,
                    $amount,
                    [
                        'type' => 'order_refund',
                        'order_id' => $order->id,
                        'tenant_id' => $order->tenant_id,
                    ],
                    'refund-order-'.$order->id.'-'.StripeAdapter::toCents($amount).'-egp'
                );
            } catch (Throwable $e) {
                $this->markRefundFailed($order->id, $e->getMessage());

                throw new RuntimeException('Stripe refund failed: '.$e->getMessage(), 0, $e);
            }

            if (! in_array($refund['status'] ?? null, ['succeeded', 'pending'], true)
                || (int) ($refund['amount'] ?? 0) !== StripeAdapter::toCents($amount)
                || strtolower((string) ($refund['currency'] ?? '')) !== 'egp') {
                $this->markRefundFailed($order->id, 'Stripe refund returned an unexpected status, amount or currency.');

                throw new RuntimeException('Stripe refund returned an unexpected status, amount or currency.');
            }

            $stripeRefundId = $refund['id'] ?? null;
            $gateway = 'stripe';
        } else {
            $fallbackReason = $payment
                ? 'stripe_secret_not_configured'
                : 'no_succeeded_stripe_payment_intent';

            Log::warning('Order refund processed as manual/local refund', [
                'order_id' => $order->id,
                'reason' => $fallbackReason,
            ]);
        }

        // Phase 3: finalize local bookkeeping exactly once.
        return DB::transaction(function () use ($order, $payment, $actorId, $amount, $stripeRefundId, $gateway, $fallbackReason) {
            $order = $this->lockOrder($order->id);

            if ($this->isRefunded($order)) {
                return $order->refresh();
            }

            $data = $this->refundData($order);
            $data['gateway'] = $gateway;
            $data['fallback_reason'] = $fallbackReason;
            $data['stripe_refund_id'] = $stripeRefundId;
            $data['processed_by'] = $actorId;
            $data['processed_at'] = now()->toDateTimeString();
            $data['amount'] = $amount;
            $data['currency'] = 'EGP';

            $invoice = $this->invoiceRepo->findByOrder($order->id);
            if ($invoice && $invoice->status !== 'inactive') {
                $this->invoiceRepo->update($invoice, ['status' => 'inactive']);
            }

            $this->reverseWalletTransactions($order);

            $order->forceFill([
                'status' => 'refunded',
                'payment_status' => 'refunded',
                'refund_status' => 'refunded',
                'refund_amount' => $amount,
                'refund_currency' => 'EGP',
                'stripe_refund_id' => $stripeRefundId,
                'refunded_at' => now(),
                'refund_request_data' => json_encode($data),
                // total_amount/base_price and order items are intentionally
                // preserved as the historical record of what was refunded.
            ])->save();

            if ($payment) {
                $payment = Payment::withoutGlobalScopes()->whereKey($payment->id)->lockForUpdate()->first();
                if ($payment && ! $payment->refunded_at) {
                    $paymentData = is_array($payment->payment_data) ? $payment->payment_data : [];
                    unset($paymentData['client_secret']);
                    $payment->forceFill([
                        'refunded_at' => now(),
                        'stripe_refund_id' => $stripeRefundId,
                        'payment_data' => array_merge($paymentData, [
                            'refund' => [
                                'gateway' => $gateway,
                                'stripe_refund_id' => $stripeRefundId,
                                'amount' => $amount,
                                'currency' => 'EGP',
                                'refunded_at' => now()->toDateTimeString(),
                            ],
                        ]),
                    ])->save();
                }
            }

            $this->couponUsageService->rollbackCouponForOrder($order);

            DB::afterCommit(function () use ($order, $actorId) {
                event(new OrderRefundProcessed($order, $actorId));
            });

            return $order->refresh();
        });
    }

    private function reverseWalletTransactions(Order $order): void
    {
        $hasWalletRows = DB::table('wallet_transactions')
            ->where('order_id', $order->id)
            ->exists();

        if (! $hasWalletRows) {
            // Nothing was ever credited for this order; creating negative
            // reversals would invent a debt.
            return;
        }

        $providerShare = (float) $order->base_price - (float) ($order->discount ?? 0);
        $tenantShare = (float) $order->total_amount - $providerShare;

        $this->walletRepo->create([
            'order_id' => $order->id,
            'provider_id' => $order->provider_id,
            'tenant_id' => $order->tenant_id,
            'amount' => -1 * $providerShare,
            'type' => 'provider',
            'status' => 'completed',
            'released_at' => now(),
        ]);

        $this->walletRepo->create([
            'order_id' => $order->id,
            'tenant_id' => $order->tenant_id,
            'amount' => -1 * $tenantShare,
            'type' => 'tenant',
            'status' => 'completed',
            'released_at' => now(),
        ]);

        $this->walletRepo->create([
            'order_id' => $order->id,
            'tenant_id' => $order->tenant_id,
            'amount' => -1 * (float) $order->total_amount,
            'type' => 'super_admin',
            'status' => 'completed',
            'released_at' => now(),
        ]);
    }

    private function markRefundFailed(int $orderId, string $error): void
    {
        DB::transaction(function () use ($orderId, $error) {
            $order = $this->lockOrder($orderId);

            if ($this->isRefunded($order)) {
                return;
            }

            $data = $this->refundData($order);
            $data['last_error'] = $error;
            $data['last_failed_at'] = now()->toDateTimeString();

            $order->forceFill([
                'refund_status' => 'failed',
                'refund_request_data' => json_encode($data),
            ])->save();
        });
    }

    private function assertRefundable(Order $order, bool $allowRequestedWithinWindow = false): void
    {
        if (! $order->paid_at || $order->payment_status !== 'paid') {
            throw new RuntimeException('Order not paid');
        }

        $refundableUntil = Carbon::parse($order->paid_at)->addDays(15);

        if (Carbon::now()->greaterThan($refundableUntil)) {
            // A refund requested inside the window may still be approved
            // after it; a brand-new refund may not start after it.
            $requestedAt = $order->refund_requested_at ? Carbon::parse($order->refund_requested_at) : null;

            if (! $allowRequestedWithinWindow
                || ! $requestedAt
                || $requestedAt->greaterThan($refundableUntil)) {
                throw new RuntimeException('Refund window expired');
            }
        }
    }

    private function isRefunded(Order $order): bool
    {
        return ($order->refund_status ?? null) === 'refunded'
            || $order->status === 'refunded'
            || $order->payment_status === 'refunded';
    }

    private function lockOrder(int $orderId): Order
    {
        $order = Order::withoutGlobalScopes()->whereKey($orderId)->lockForUpdate()->first();

        if (! $order) {
            throw new RuntimeException('Order not found.');
        }

        return $order;
    }

    private function refundData(Order $order): array
    {
        $data = $order->refund_request_data ?? null;

        if (is_array($data)) {
            return $data;
        }

        if (is_string($data) && $data !== '') {
            $decoded = json_decode($data, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
