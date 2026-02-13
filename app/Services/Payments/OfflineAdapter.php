<?php

namespace App\Services\Payments;

use App\Models\OfflinePayment;

class OfflineAdapter implements PaymentAdapterInterface
{
    public function getAdapterName(): string
    {
        return 'offline';
    }

    public function createIntent(array $data): array
    {
        $offline = OfflinePayment::create([
            'tenant_id'      => $data['tenant_id'],
            'customer_id'    => $data['customer_id'],
            'amount'         => $data['amount'],
            'notes'          => $data['notes'] ?? null,
            'phone'          => $data['phone'] ?? null,
            'whatsapp'       => $data['whatsapp'] ?? null,
            'type'           => $data['type'],           // subscription | order
            'reference_id'   => $data['reference_id'],   // subscription_id | order_id
            'status'         => 'pending',
        ]);

        return [
            'payment_intent_id' => "offline-{$offline->id}",
            'status'            => 'pending',
            'method'            => 'offline',
            'offline_id'        => $offline->id,
        ];
    }

    public function confirm(string $paymentIntentId, array $data = []): array
    {
        return [
            'payment_intent_id' => $paymentIntentId,
            'status'            => 'pending_admin_confirmation',
        ];
    }

    public function verify(string $paymentIntentId): array
    {
        $id = str_replace("offline-", "", $paymentIntentId);
        $offline = OfflinePayment::findOrFail($id);

        return [
            'payment_intent_id' => $paymentIntentId,
            'status'            => $offline->status,
        ];
    }

    public function cancel(string $paymentIntentId): array
    {
        $id = str_replace("offline-", "", $paymentIntentId);
        $offline = OfflinePayment::findOrFail($id);

        $offline->update(['status' => 'cancelled']);

        return ['status' => 'cancelled'];
    }
}