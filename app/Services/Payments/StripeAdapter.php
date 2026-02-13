<?php

namespace App\Services\Payments;

use Stripe\Stripe;
use Stripe\PaymentIntent;

class StripeAdapter implements PaymentAdapterInterface
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    public function getAdapterName(): string
    {
        return 'stripe';
    }

    public function createIntent(array $data): array
    {
        $intent = PaymentIntent::create([
            'amount'   => intval($data['amount'] * 100),
            'currency' => $data['currency'] ?? 'usd',
            'payment_method_types' => ['card'],
            'metadata' => [
                'type' => $data['type'] ?? null,         // default للتأكد
                'reference_id' => $data['reference_id'] ?? null,
                'tenant_id' => $data['tenant_id'] ?? null,
            ],
        ]);

        return $intent->toArray();
    }

    public function confirm(string $paymentIntentId, array $data = []): array
    {
        $intent = PaymentIntent::retrieve($paymentIntentId);

        $confirmData = [];
        if (!empty($data['payment_method'])) {
            $confirmData['payment_method'] = $data['payment_method'];
        }

        $intent->confirm($confirmData);

        return $intent->toArray();
    }

    public function verify(string $paymentIntentId): array
    {
        return PaymentIntent::retrieve($paymentIntentId)->toArray();
    }

    public function cancel(string $paymentIntentId): array
    {
        $intent = PaymentIntent::retrieve($paymentIntentId);
        $intent->cancel();

        return $intent->toArray();
    }
}