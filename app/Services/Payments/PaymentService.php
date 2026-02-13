<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Exception;
use Illuminate\Support\Facades\Log;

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
        if (!isset($this->drivers[$method])) {
            throw new Exception("Payment driver [$method] not found.");
        }

        return $this->drivers[$method];
    }

    /**
     * Create a payment intent and store the local Payment record with correct foreign IDs
     */
    public function createPaymentIntent(string $method, array $data): Payment
    {
        $adapter = $this->driver($method);

        $intent = $adapter->createIntent([
            'amount'       => $data['amount'],
            'currency'     => $data['currency'] ?? 'usd',
            'type'         => $data['type'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'tenant_id'    => $data['tenant_id'],
        ]);

        // Extract metadata – this is the most reliable source
        $metadata = $intent['metadata'] ?? [];

        $orderId = null;
        $subscriptionId = null;

        $refType = $metadata['type'] ?? null;
        $refIdString = $metadata['reference_id'] ?? null;

        // Critical Fix: Convert reference_id from string to integer
        $refId = $refIdString !== null ? (int) $refIdString : null;

        if ($refType === 'order' && $refId !== null) {
            $orderId = $refId;
        } elseif ($refType === 'subscription' && $refId !== null) {
            $subscriptionId = $refId;
        }

        // Fallback if metadata is missing (e.g., offline or old bug)
        if ($orderId === null && $subscriptionId === null) {
            if (!empty($data['type']) && !empty($data['reference_id'])) {
                $fallbackRefId = (int) $data['reference_id'];

                if ($data['type'] === 'order') {
                    $orderId = $fallbackRefId;
                } elseif ($data['type'] === 'subscription') {
                    $subscriptionId = $fallbackRefId;
                }

                Log::info('PaymentService: Used fallback for reference ID', [
                    'type' => $data['type'],
                    'reference_id' => $fallbackRefId,
                ]);
            }
        }

        // Optional: Log for monitoring (remove in full production if not needed)
        Log::info('PaymentService: Created Payment Record', [
            'intent_id'              => $intent['id'] ?? null,
            'method'                 => $method,
            'order_id'               => $orderId,
            'tenant_subscription_id' => $subscriptionId,
            'source'                 => $orderId || $subscriptionId ? 'metadata' : 'fallback',
        ]);

        return Payment::create([
            'tenant_id'              => $data['tenant_id'],
            'order_id'               => $orderId,
            'tenant_subscription_id' => $subscriptionId,
            'payment_intent_id'      => $intent['id'] ?? null,
            'payment_method'         => $method,
            'status'                 => 'pending',
            'amount'                 => $data['amount'],
            'payment_data'           => $intent,
        ]);
    }

    // Rest of methods unchanged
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
}
