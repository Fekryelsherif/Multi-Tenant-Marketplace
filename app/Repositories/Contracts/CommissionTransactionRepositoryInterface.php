<?php

namespace App\Repositories\Contracts;

use App\Models\CommissionTransaction;

interface CommissionTransactionRepositoryInterface
{
    public function create(array $data): CommissionTransaction;
    public function getByOrder(int $orderId): ?CommissionTransaction;
}
