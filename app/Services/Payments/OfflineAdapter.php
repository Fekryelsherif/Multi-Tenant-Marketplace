<?php

namespace App\Services\Payments;

use App\Models\OfflinePayment;
use InvalidArgumentException;

class OfflineAdapter implements PaymentAdapterInterface
{
    public function getAdapterName(): string
    {
        return 'offline';
    }

    public function createIntent(array $data): array
    {
        $type = $data['type'] ?? null;
        $referenceId = isset($data['reference_id']) ? (int) $data['reference_id'] : 0;
        $tenantId = isset($data['tenant_id']) ? (int) $data['tenant_id'] : 0;

        if (! in_array($type, ['order', 'subscription'], true) || $referenceId <= 0 || $tenantId <= 0) {
            throw new InvalidArgumentException('Offline payment type, reference_id and tenant_id are required.');
        }

        StripeAdapter::normalizeCurrency($data['currency'] ?? null);

        // forceFill: requested_by/amount/currency are not in the model
        // $fillable list, so mass assignment would silently drop them.
        $offline = new OfflinePayment();
        $offline->forceFill([
            'tenant_id' => $tenantId,
            'order_id' => $type === 'order' ? $referenceId : null,
            'tenant_subscription_id' => $type === 'subscription' ? $referenceId : null,
            'requested_by' => $data['requested_by'] ?? $data['customer_id'] ?? null,
            'amount' => $data['amount'],
            'currency' => 'EGP',
            'notes' => $data['notes'] ?? null,
            // phone is NOT NULL in the original migration; offline requests
            // created through the dedicated endpoints always carry a phone,
            // while subscription registration may not.
            'phone' => $data['phone'] ?? '',
            'whatsapp' => $data['whatsapp'] ?? null,
            'status' => 'pending',
        ])->save();

        return [
            'id' => "offline-{$offline->id}",
            'payment_intent_id' => "offline-{$offline->id}",
            'status' => 'pending',
            'method' => 'offline',
            'offline_id' => $offline->id,
            'currency' => 'egp',
            'metadata' => [
                'type' => $type,
                'reference_id' => (string) $referenceId,
                'tenant_id' => (string) $tenantId,
            ],
        ];
    }

    public function confirm(string $paymentIntentId, array $data = []): array
    {
        return [
            'payment_intent_id' => $paymentIntentId,
            'status' => 'pending_admin_confirmation',
        ];
    }

    public function verify(string $paymentIntentId): array
    {
        $offline = OfflinePayment::withoutGlobalScopes()->findOrFail($this->offlineId($paymentIntentId));

        return [
            'payment_intent_id' => $paymentIntentId,
            'status' => $offline->status,
        ];
    }

    public function cancel(string $paymentIntentId): array
    {
        $offline = OfflinePayment::withoutGlobalScopes()->findOrFail($this->offlineId($paymentIntentId));

        if ($offline->status === 'paid') {
            throw new \RuntimeException('A paid offline payment cannot be cancelled.');
        }

        if ($offline->status !== 'cancelled') {
            $offline->update(['status' => 'cancelled']);
        }

        return ['status' => 'cancelled'];
    }

    private function offlineId(string $paymentIntentId): int
    {
        if (! preg_match('/^offline-(\d+)$/', $paymentIntentId, $matches)) {
            throw new InvalidArgumentException('Invalid offline payment reference.');
        }

        return (int) $matches[1];
    }
}
