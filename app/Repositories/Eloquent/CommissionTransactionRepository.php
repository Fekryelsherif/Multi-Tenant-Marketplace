<?php

namespace App\Repositories\Eloquent;
use App\Models\CommissionTransaction;
use App\Repositories\Contracts\CommissionTransactionRepositoryInterface;

class CommissionTransactionRepository implements CommissionTransactionRepositoryInterface
{
    public function create(array $data): CommissionTransaction
    {
        return CommissionTransaction::create($data);
    }

    public function getByOrder(int $orderId): ?CommissionTransaction
    {
        return CommissionTransaction::where('order_id', $orderId)->first();
    }
}
