<?php

namespace App\Services\Payments;

use App\Events\OrderPaid;
use App\Events\PaymentCompleted;
use App\Events\SubscriptionUpdated;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TenantSubscription;
use App\Services\CouponUsageService;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Stripe\Webhook;
use Throwable;

/**
 * Single Stripe webhook processor for BOTH order and subscription
 * PaymentIntents (the old Tenant\WebhookController was a duplicate class
 * with a wrong namespace/name and is now a thin delegate to this service).
 *
 * Guarantees:
 *  - signature verified with services.stripe.webhook_secret (whsec_...),
 *    never with the API secret; missing secret/signature is rejected
 *    (fail closed, no unsigned fallback);
 *  - idempotency through the stripe_events table (unique event_id) written
 *    in the same transaction as the payment transition, plus row locks on
 *    the payment and the order/subscription, so a redelivered event, a
 *    manual-complete call, or a poller cannot apply side effects twice
 *    (wallet rows, coupon consumption, events);
 *  - amount (minor units), currency (EGP) and metadata
 *    (type/reference_id/tenant_id) are validated against the local
 *    Payment and order/subscription before anything is marked paid.
 */
class StripeWebhookService
{
    public function __construct(
        protected WalletService $walletService,
        protected CouponUsageService $couponUsageService,
    ) {
    }

    /**
     * @return array{status:int, body:array}
     */
    public function handleWebhook(string $payload, ?string $signature): array
    {
        $webhookSecret = config('services.stripe.webhook_secret');

        if (! is_string($webhookSecret) || trim($webhookSecret) === '') {
            Log::error('Stripe webhook rejected: webhook secret is not configured.');

            return ['status' => 503, 'body' => ['message' => 'Webhook is not configured']];
        }

        if (! $signature) {
            return ['status' => 400, 'body' => ['message' => 'Missing Stripe-Signature header']];
        }

        try {
            $event = Webhook::constructEvent($payload, $signature, $webhookSecret);
        } catch (Throwable $e) {
            Log::warning('Stripe webhook signature verification failed', ['error' => $e->getMessage()]);

            return ['status' => 400, 'body' => ['message' => 'Invalid signature']];
        }

        if (($event->type ?? null) !== 'payment_intent.succeeded') {
            return ['status' => 200, 'body' => ['received' => true, 'ignored' => true]];
        }

        $intent = $this->normalizeIntent($event->data->object ?? null);

        try {
            $result = $this->processSucceededPaymentIntent($intent, $event->id ?? null, 'webhook');
        } catch (InvalidArgumentException|RuntimeException $e) {
            Log::warning('Stripe webhook payment validation failed', [
                'event_id' => $event->id ?? null,
                'intent_id' => $intent['id'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return ['status' => 422, 'body' => ['message' => 'Payment validation failed']];
        }

        return ['status' => 200, 'body' => array_merge(['received' => true], $result)];
    }

    /**
     * Apply a succeeded PaymentIntent exactly once. Shared by the webhook,
     * the authenticated manual-complete endpoint and the pending poller;
     * $eventId is null for the latter two, where the payment/order state
     * transition under lock provides the idempotency.
     *
     * @return array{processed:bool, duplicate:bool, type:string, reference_id:int}
     */
    public function processSucceededPaymentIntent(array $intent, ?string $eventId = null, string $source = 'webhook'): array
    {
        if (($intent['status'] ?? null) !== 'succeeded') {
            throw new InvalidArgumentException('PaymentIntent is not in succeeded status.');
        }

        $intentId = $intent['id'] ?? null;
        $metadata = is_array($intent['metadata'] ?? null) ? $intent['metadata'] : [];
        $type = $metadata['type'] ?? null;
        $referenceId = isset($metadata['reference_id']) ? (int) $metadata['reference_id'] : 0;
        $tenantId = isset($metadata['tenant_id']) ? (int) $metadata['tenant_id'] : 0;
        $currency = strtolower((string) ($intent['currency'] ?? ''));
        $amountCents = (int) ($intent['amount_received'] ?? $intent['amount'] ?? 0);

        if (! $intentId || ! in_array($type, ['order', 'subscription'], true) || $referenceId <= 0 || $tenantId <= 0) {
            throw new InvalidArgumentException('PaymentIntent metadata is missing or invalid.');
        }

        if ($currency !== 'egp') {
            throw new InvalidArgumentException('PaymentIntent currency is not EGP.');
        }

        if ($amountCents <= 0) {
            throw new InvalidArgumentException('PaymentIntent amount is invalid.');
        }

        return PaymentService::withTenantContext($tenantId, fn () => DB::transaction(function () use ($intent, $intentId, $eventId, $source, $type, $referenceId, $tenantId, $amountCents) {
            if ($eventId !== null && ! $this->recordStripeEvent($eventId, $intentId, $intent)) {
                return ['processed' => false, 'duplicate' => true, 'type' => $type, 'reference_id' => $referenceId];
            }

            $payment = Payment::withoutGlobalScopes()
                ->where('payment_intent_id', $intentId)
                ->lockForUpdate()
                ->first();

            if ($payment) {
                $this->validateLocalPayment($payment, $type, $referenceId, $tenantId, $amountCents);
            }

            $result = $type === 'order'
                ? $this->processOrderPayment($intent, $payment, $referenceId, $tenantId, $amountCents, $source)
                : $this->processSubscriptionPayment($intent, $payment, $referenceId, $tenantId, $amountCents, $source);

            if ($payment && $payment->status !== 'succeeded') {
                $data = is_array($payment->payment_data) ? $payment->payment_data : [];
                unset($data['client_secret']);

                $payment->forceFill([
                    'status' => 'succeeded',
                    'paid_at' => $payment->paid_at ?: now(),
                    'currency' => 'EGP',
                    'payment_data' => array_merge($data, [
                        'last_processed_via' => $source,
                        'last_intent_status' => 'succeeded',
                        'amount_received' => $amountCents,
                        'currency' => 'egp',
                    ]),
                ])->save();
            }

            return $result;
        }));
    }

    /**
     * Insert the event row; returns false when this event was already
     * processed (unique event_id). Runs inside the processing transaction:
     * if processing fails and rolls back, the event row disappears too, so
     * Stripe's retry can process it for real.
     */
    private function recordStripeEvent(string $eventId, string $intentId, array $intent): bool
    {
        $inserted = DB::table('stripe_events')->insertOrIgnore([
            'event_id' => $eventId,
            'type' => 'payment_intent.succeeded',
            'payment_intent_id' => $intentId,
            'status' => 'processed',
            'payload' => json_encode($this->sanitizeIntent($intent)),
            'processed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $inserted > 0;
    }

    private function validateLocalPayment(Payment $payment, string $type, int $referenceId, int $tenantId, int $amountCents): void
    {
        if ($payment->payment_method !== 'stripe'
            || (int) $payment->tenant_id !== $tenantId
            || ($type === 'order' && (int) $payment->order_id !== $referenceId)
            || ($type === 'subscription' && (int) $payment->tenant_subscription_id !== $referenceId)) {
            throw new InvalidArgumentException('PaymentIntent does not match the local payment record.');
        }

        if (StripeAdapter::toCents($payment->amount) !== $amountCents) {
            throw new InvalidArgumentException('PaymentIntent amount does not match the local payment amount.');
        }

        if (strtoupper((string) ($payment->currency ?: 'EGP')) !== 'EGP') {
            throw new InvalidArgumentException('Local payment currency is not EGP.');
        }
    }

    private function processOrderPayment(array $intent, ?Payment $payment, int $orderId, int $tenantId, int $amountCents, string $source): array
    {
        $order = Order::withoutGlobalScopes()->whereKey($orderId)->lockForUpdate()->first();

        if (! $order) {
            throw new InvalidArgumentException('Order not found for PaymentIntent.');
        }

        if ((int) $order->tenant_id !== $tenantId) {
            throw new InvalidArgumentException('PaymentIntent tenant does not match the order tenant.');
        }

        if (StripeAdapter::toCents($order->total_amount) !== $amountCents) {
            throw new InvalidArgumentException('PaymentIntent amount does not match the order total.');
        }

        if ($order->payment_status === 'paid' || in_array($order->status, ['paid', 'completed'], true)) {
            $paidIntentId = $this->decodeJson($order->payment_data ?? null)['payment_intent_id'] ?? null;

            if ($paidIntentId === $intent['id'] || ($payment && $payment->status === 'succeeded')) {
                return ['processed' => false, 'duplicate' => true, 'type' => 'order', 'reference_id' => $orderId];
            }

            throw new RuntimeException('Order is already paid through another payment.');
        }

        if (in_array($order->status, ['cancelled', 'refunded'], true) || $order->payment_status === 'refunded') {
            throw new RuntimeException('Order is not payable.');
        }

        $orderData = $this->decodeJson($order->payment_data ?? null);

        $order->forceFill([
            'status' => 'paid',
            'payment_status' => 'paid',
            'paid_at' => now(),
            // orders.payment_data has no array cast on the model.
            'payment_data' => json_encode(array_merge($orderData, [
                'payment_intent_id' => $intent['id'],
                'currency' => 'EGP',
                'amount' => $amountCents / 100,
                'paid_at' => now()->toDateTimeString(),
                'processed_via' => $source,
            ])),
        ])->save();

        if ((float) ($order->discount ?? 0) > 0
            && ! CouponUsage::where('order_id', $order->id)->exists()) {
            $this->couponUsageService->consumeCouponForOrder($order);
        }

        // Wallet rows are created once, inside this transaction and only on
        // the unpaid -> paid transition guarded by the order row lock.
        $this->walletService->recordOrderPayment($order);

        DB::afterCommit(function () use ($order, $intent) {
            event(new OrderPaid($order));
            event(new PaymentCompleted(
                referenceId: $order->id,
                referenceType: 'order',
                amount: (float) $order->total_amount,
                tenantId: $order->tenant_id,
                initiatorId: $order->customer_id,
                initiatorType: 'customer',
                metadata: ['payment_intent_id' => $intent['id'], 'currency' => 'EGP']
            ));
        });

        return ['processed' => true, 'duplicate' => false, 'type' => 'order', 'reference_id' => $orderId];
    }

    private function processSubscriptionPayment(array $intent, ?Payment $payment, int $subscriptionId, int $tenantId, int $amountCents, string $source): array
    {
        $subscription = TenantSubscription::withoutGlobalScopes()
            ->with('plan')
            ->whereKey($subscriptionId)
            ->lockForUpdate()
            ->first();

        if (! $subscription) {
            throw new InvalidArgumentException('Subscription not found for PaymentIntent.');
        }

        if ((int) $subscription->tenant_id !== $tenantId) {
            throw new InvalidArgumentException('PaymentIntent tenant does not match the subscription tenant.');
        }

        if (! $subscription->plan || StripeAdapter::toCents($subscription->plan->price) !== $amountCents) {
            throw new InvalidArgumentException('PaymentIntent amount does not match the subscription plan price.');
        }

        if ($subscription->payment_status === 'paid' && $subscription->status === 'active') {
            $paidIntentId = is_array($subscription->payment_data)
                ? ($subscription->payment_data['payment_intent_id'] ?? null)
                : null;

            if ($paidIntentId === $intent['id'] || ($payment && $payment->status === 'succeeded')) {
                return ['processed' => false, 'duplicate' => true, 'type' => 'subscription', 'reference_id' => $subscriptionId];
            }

            throw new RuntimeException('Subscription is already paid through another payment.');
        }

        if ($subscription->status === 'cancelled') {
            throw new RuntimeException('Subscription is not payable.');
        }

        $start = now();
        $end = $start->copy()->addDays((int) $subscription->plan->duration_in_days);
        $existingData = is_array($subscription->payment_data) ? $subscription->payment_data : [];
        // Drop any nested provider payload (registration stored the whole
        // Payment model, including its client_secret, in payment_data).
        unset($existingData['client_secret'], $existingData['payment_data']);

        $subscription->forceFill([
            'status' => 'active',
            'payment_status' => 'paid',
            'payment_method' => 'stripe',
            'start_date' => $start,
            'end_date' => $end,
            'payment_data' => array_merge($existingData, [
                'payment_intent_id' => $intent['id'],
                'currency' => 'EGP',
                'amount' => $amountCents / 100,
                'paid_at' => now()->toDateTimeString(),
                'processed_via' => $source,
            ]),
        ])->save();

        DB::afterCommit(function () use ($subscription, $intent) {
            event(new SubscriptionUpdated($subscription, 'paid'));
            event(new PaymentCompleted(
                referenceId: $subscription->id,
                referenceType: 'subscription',
                amount: (float) ($subscription->plan->price ?? 0),
                tenantId: $subscription->tenant_id,
                initiatorId: null,
                initiatorType: 'tenant_admin',
                metadata: ['payment_intent_id' => $intent['id'], 'currency' => 'EGP']
            ));
        });

        return ['processed' => true, 'duplicate' => false, 'type' => 'subscription', 'reference_id' => $subscriptionId];
    }

    private function normalizeIntent(mixed $object): array
    {
        if (is_array($object)) {
            return $object;
        }

        if (is_object($object) && method_exists($object, 'toArray')) {
            return $object->toArray();
        }

        if (is_object($object)) {
            return json_decode(json_encode($object), true) ?: [];
        }

        return [];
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

    private function sanitizeIntent(array $intent): array
    {
        unset($intent['client_secret']);

        return $intent;
    }
}
