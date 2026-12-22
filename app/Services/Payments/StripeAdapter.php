<?php

namespace App\Services\Payments;

use InvalidArgumentException;
use RuntimeException;
use Stripe\PaymentIntent;
use Stripe\Refund;
use Stripe\Stripe;

class StripeAdapter implements PaymentAdapterInterface
{
    public function getAdapterName(): string
    {
        return 'stripe';
    }

    public static function isConfigured(): bool
    {
        $secret = config('services.stripe.secret');

        return is_string($secret) && trim($secret) !== '';
    }

    /**
     * Fail closed: never call Stripe (or pretend to) without an API secret.
     */
    protected function configure(): void
    {
        if (! self::isConfigured()) {
            throw new RuntimeException('Stripe is not configured.');
        }

        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * Convert a major-unit amount (EGP) to minor units (piastres/cents).
     * Rounding (not truncation) so 19.99 becomes 1999, not 1998.
     */
    public static function toCents(float|int|string $amount): int
    {
        if (! is_numeric($amount)) {
            throw new InvalidArgumentException('Payment amount must be numeric.');
        }

        $cents = (int) round(((float) $amount) * 100);

        if ($cents <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return $cents;
    }

    public static function normalizeCurrency(?string $currency): string
    {
        $currency = strtolower(trim((string) ($currency ?: config('services.stripe.currency', 'egp'))));

        if ($currency !== 'egp') {
            throw new InvalidArgumentException('Only EGP payments are supported.');
        }

        return $currency;
    }

    public function createIntent(array $data): array
    {
        $this->configure();

        $type = $data['type'] ?? null;
        $referenceId = isset($data['reference_id']) ? (int) $data['reference_id'] : 0;
        $tenantId = isset($data['tenant_id']) ? (int) $data['tenant_id'] : 0;

        if (! in_array($type, ['order', 'subscription'], true) || $referenceId <= 0 || $tenantId <= 0) {
            throw new InvalidArgumentException('Payment metadata type, reference_id and tenant_id are required.');
        }

        $params = [
            'amount' => self::toCents($data['amount'] ?? 0),
            'currency' => self::normalizeCurrency($data['currency'] ?? null),
            'payment_method_types' => ['card'],
            'metadata' => [
                'type' => $type,
                'reference_id' => (string) $referenceId,
                'tenant_id' => (string) $tenantId,
            ],
        ];

        $options = [];
        if (! empty($data['idempotency_key'])) {
            $options['idempotency_key'] = (string) $data['idempotency_key'];
        }

        return PaymentIntent::create($params, $options)->toArray();
    }

    public function confirm(string $paymentIntentId, array $data = []): array
    {
        $this->configure();

        $intent = PaymentIntent::retrieve($paymentIntentId);

        $confirmData = [];
        if (! empty($data['payment_method'])) {
            $confirmData['payment_method'] = $data['payment_method'];
        }

        $intent->confirm($confirmData);

        return $intent->toArray();
    }

    public function verify(string $paymentIntentId): array
    {
        $this->configure();

        return PaymentIntent::retrieve($paymentIntentId)->toArray();
    }

    public function retrievePaymentIntent(string $paymentIntentId): array
    {
        return $this->verify($paymentIntentId);
    }

    public function cancel(string $paymentIntentId): array
    {
        $this->configure();

        $intent = PaymentIntent::retrieve($paymentIntentId);
        $intent->cancel();

        return $intent->toArray();
    }

    /**
     * Create a Stripe refund for a succeeded PaymentIntent.
     * The deterministic idempotency key makes a retry after a crash/timeout
     * return the original refund instead of refunding twice.
     */
    public function createRefund(string $paymentIntentId, float|int|string $amount, array $metadata, string $idempotencyKey): array
    {
        $this->configure();

        $refund = Refund::create([
            'payment_intent' => $paymentIntentId,
            'amount' => self::toCents($amount),
            'metadata' => array_map(fn ($value) => (string) $value, $metadata),
        ], [
            'idempotency_key' => $idempotencyKey,
        ]);

        return $refund->toArray();
    }
}
