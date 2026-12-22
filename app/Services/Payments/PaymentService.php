<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Models\TenantSubscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class PaymentService
{
    protected array $drivers = [];

    public function __construct(
        protected StripeAdapter $stripe,
        protected OfflineAdapter $offline,
    ) {
        $this->drivers['stripe'] = $this->stripe;
        $this->drivers['offline'] = $this->offline;
    }

    public function driver(string $method): PaymentAdapterInterface
    {
        if (! isset($this->drivers[$method])) {
            throw new InvalidArgumentException("Payment driver [{$method}] not found.");
        }

        return $this->drivers[$method];
    }

    /**
     * Create (or reuse the still-pending) payment intent for an order or a
     * tenant subscription and store the local Payment record.
     *
     * Idempotency, in layers:
     *  - the referenced order/subscription row is locked, so two concurrent
     *    create calls cannot both create intents;
     *  - an existing pending Payment for the same reference, method, amount
     *    and currency is returned instead of creating a second intent
     *    (double-click / client retry);
     *  - a Stripe idempotency key is sent: derived from the client's
     *    Idempotency-Key header when present, otherwise a fresh UUID. If the
     *    Stripe call succeeds but the local insert fails, a retry carrying
     *    the same client key returns the same PaymentIntent from Stripe and
     *    the unique payment_intent_id constraint resolves to the stored row.
     *
     * The amount is validated against the order total / plan price and the
     * currency is EGP only; callers cannot invent an amount.
     */
    public function createPaymentIntent(string $method, array $data): Payment
    {
        $adapter = $this->driver($method);

        $type = $data['type'] ?? null;
        $referenceId = isset($data['reference_id']) ? (int) $data['reference_id'] : 0;
        $tenantId = isset($data['tenant_id']) ? (int) $data['tenant_id'] : 0;
        $currency = StripeAdapter::normalizeCurrency($data['currency'] ?? null);
        $amountCents = StripeAdapter::toCents($data['amount'] ?? 0);

        if (! in_array($type, ['order', 'subscription'], true) || $referenceId <= 0 || $tenantId <= 0) {
            throw new InvalidArgumentException('Payment type, reference_id and tenant_id are required.');
        }

        if ($method === 'stripe' && ! StripeAdapter::isConfigured()) {
            throw new RuntimeException('Stripe is not configured.');
        }

        $clientKey = isset($data['idempotency_key']) && trim((string) $data['idempotency_key']) !== ''
            ? trim((string) $data['idempotency_key'])
            : null;

        $stripeIdempotencyKey = $clientKey !== null
            ? 'pi_'.hash('sha256', implode('|', [$type, $referenceId, $tenantId, $amountCents, $currency, $clientKey]))
            : 'pi_'.Str::uuid()->toString();

        return self::withTenantContext($tenantId, fn () => DB::transaction(function () use ($adapter, $method, $data, $type, $referenceId, $tenantId, $currency, $amountCents, $stripeIdempotencyKey) {
            $this->lockAndValidateReference($type, $referenceId, $tenantId, $amountCents);

            $existing = Payment::withoutGlobalScopes()
                ->where('payment_method', $method)
                ->where('tenant_id', $tenantId)
                ->where($type === 'order' ? 'order_id' : 'tenant_subscription_id', $referenceId)
                ->where('status', 'pending')
                ->where('currency', strtoupper($currency))
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($existing && StripeAdapter::toCents($existing->amount) === $amountCents) {
                return $existing;
            }

            $intent = $adapter->createIntent(array_merge($data, [
                'amount' => $amountCents / 100,
                'currency' => $currency,
                'type' => $type,
                'reference_id' => $referenceId,
                'tenant_id' => $tenantId,
                'idempotency_key' => $stripeIdempotencyKey,
            ]));

            $intentId = $intent['id'] ?? $intent['payment_intent_id'] ?? null;

            if (! $intentId) {
                throw new RuntimeException('Payment provider did not return a payment intent id.');
            }

            // Never trust provider metadata blindly: it must echo our reference.
            $metadata = $intent['metadata'] ?? [];
            if (($metadata['type'] ?? $type) !== $type
                || (int) ($metadata['reference_id'] ?? $referenceId) !== $referenceId
                || (int) ($metadata['tenant_id'] ?? $tenantId) !== $tenantId) {
                throw new RuntimeException('Payment provider returned mismatched metadata.');
            }

            $payment = new Payment();
            $payment->forceFill([
                'tenant_id' => $tenantId,
                'order_id' => $type === 'order' ? $referenceId : null,
                'tenant_subscription_id' => $type === 'subscription' ? $referenceId : null,
                'payment_intent_id' => $intentId,
                'payment_method' => $method,
                'status' => 'pending',
                'amount' => $amountCents / 100,
                'currency' => strtoupper($currency),
                'payment_data' => array_merge($intent, [
                    '_idempotency_key_hash' => hash('sha256', $stripeIdempotencyKey),
                ]),
            ]);

            try {
                $payment->save();
            } catch (QueryException $e) {
                $stored = Payment::withoutGlobalScopes()
                    ->where('payment_intent_id', $intentId)
                    ->first();

                if ($stored) {
                    return $stored;
                }

                throw $e;
            }

            Log::info('PaymentService: created payment intent', [
                'intent_id' => $intentId,
                'method' => $method,
                'type' => $type,
                'reference_id' => $referenceId,
                'tenant_id' => $tenantId,
            ]);

            return $payment;
        }));
    }

    /**
     * Run payment work under the validated tenant's context. Tenant-scoped
     * models fail closed without a context (webhooks have no authenticated
     * tenant), and BelongsToTenant would otherwise overwrite tenant_id on
     * create with whatever context the request happened to carry. The
     * previous context is always restored.
     */
    public static function withTenantContext(int $tenantId, callable $callback): mixed
    {
        $previous = TenantContext::get();
        $previousBypass = TenantContext::bypass();
        $tenant = Tenant::find($tenantId);

        if ($tenant) {
            TenantContext::set($tenant);
        }

        try {
            return $callback();
        } finally {
            TenantContext::set($previous, $previousBypass);
        }
    }

    /**
     * Lock the referenced row and check tenant, payable state and amount.
     */
    private function lockAndValidateReference(string $type, int $referenceId, int $tenantId, int $amountCents): void
    {
        if ($type === 'order') {
            $order = Order::withoutGlobalScopes()->whereKey($referenceId)->lockForUpdate()->first();

            if (! $order) {
                throw new InvalidArgumentException('Order not found.');
            }

            if ((int) $order->tenant_id !== $tenantId) {
                throw new InvalidArgumentException('Order does not belong to the given tenant.');
            }

            if ($order->payment_status === 'paid' || in_array($order->status, ['paid', 'completed'], true)) {
                throw new RuntimeException('Order is already paid.');
            }

            if (in_array($order->status, ['cancelled', 'refunded'], true) || $order->payment_status === 'refunded') {
                throw new RuntimeException('Order is not payable.');
            }

            if (StripeAdapter::toCents($order->total_amount) !== $amountCents) {
                throw new InvalidArgumentException('Payment amount does not match the order total.');
            }

            return;
        }

        $subscription = TenantSubscription::withoutGlobalScopes()
            ->with('plan')
            ->whereKey($referenceId)
            ->lockForUpdate()
            ->first();

        if (! $subscription) {
            throw new InvalidArgumentException('Subscription not found.');
        }

        if ((int) $subscription->tenant_id !== $tenantId) {
            throw new InvalidArgumentException('Subscription does not belong to the given tenant.');
        }

        if ($subscription->payment_status === 'paid' && $subscription->status === 'active') {
            throw new RuntimeException('Subscription is already paid and active.');
        }

        if ($subscription->status === 'cancelled') {
            throw new RuntimeException('Subscription is not payable.');
        }

        if (! $subscription->plan || StripeAdapter::toCents($subscription->plan->price) !== $amountCents) {
            throw new InvalidArgumentException('Payment amount does not match the subscription plan price.');
        }
    }

    public function confirm(string $method, string $paymentIntentId, array $data = []): array
    {
        return $this->driver($method)->confirm($paymentIntentId, $data);
    }

    public function verify(string $method, string $paymentIntentId): array
    {
        return $this->driver($method)->verify($paymentIntentId);
    }

    public function cancel(string $method, string $paymentIntentId): array
    {
        return $this->driver($method)->cancel($paymentIntentId);
    }

    /*
    |--------------------------------------------------------------------------
    | Ownership helpers (client_secret must only reach the payer)
    |--------------------------------------------------------------------------
    */

    public static function userCanAccessOrder(?User $user, Order $order): bool
    {
        if (! $user) {
            return false;
        }

        return $user->type === 'super_admin'
            || ($user->type === 'customer' && (int) $order->customer_id === (int) $user->id)
            || ($user->type === 'tenant_admin' && (int) $order->tenant_id === (int) $user->tenant_id);
    }

    public static function userCanAccessSubscription(?User $user, TenantSubscription $subscription): bool
    {
        if (! $user) {
            return false;
        }

        return $user->type === 'super_admin'
            || ($user->type === 'tenant_admin' && (int) $subscription->tenant_id === (int) $user->tenant_id);
    }

    public static function userCanAccessPayment(?User $user, Payment $payment): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->type === 'super_admin') {
            return true;
        }

        if ($payment->order_id) {
            $order = Order::withoutGlobalScopes()->find($payment->order_id);

            return $order !== null && self::userCanAccessOrder($user, $order);
        }

        if ($payment->tenant_subscription_id) {
            $subscription = TenantSubscription::withoutGlobalScopes()->find($payment->tenant_subscription_id);

            return $subscription !== null && self::userCanAccessSubscription($user, $subscription);
        }

        return false;
    }

    /**
     * Sanitized payment payload for API responses: the client_secret is
     * included only for the authorized payer (callers check ownership
     * first); the raw provider payload is never returned.
     */
    public static function presentPayment(Payment $payment): array
    {
        $data = is_array($payment->payment_data) ? $payment->payment_data : [];

        return [
            'id' => $payment->id,
            'payment_intent_id' => $payment->payment_intent_id,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status,
            'amount' => (float) $payment->amount,
            'currency' => strtoupper((string) ($payment->currency ?: 'EGP')),
            'order_id' => $payment->order_id,
            'tenant_subscription_id' => $payment->tenant_subscription_id,
            'client_secret' => $data['client_secret'] ?? null,
        ];
    }
}
