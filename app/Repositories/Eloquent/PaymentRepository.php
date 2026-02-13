<?php

namespace App\Repositories\Eloquent;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;

class PaymentRepository implements PaymentRepositoryInterface
{
    public function getTenantPayments(int $tenantId, string $type = null)
    {
        $query = Payment::query()->where('tenant_id', $tenantId);

        if ($type === 'order') {
            $query->whereNotNull('order_id');
        }

        if ($type === 'subscription') {
            $query->whereNotNull('tenant_subscription_id');
        }

        return $query->latest()->paginate(20);
    }
}
