<?php

namespace App\Services;

use App\Repositories\Contracts\PaymentRepositoryInterface;

class PaymentHistoryService
{
    public function __construct(protected PaymentRepositoryInterface $paymentRepo) {}

    public function history(int $tenantId, ?string $type = null)
    {
        return $this->paymentRepo->getTenantPayments($tenantId, $type);
    }
}
