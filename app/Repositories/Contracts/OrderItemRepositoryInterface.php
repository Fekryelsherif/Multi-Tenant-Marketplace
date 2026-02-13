<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface OrderItemRepositoryInterface
{
    public function getByOrderId(int $orderId): Collection;
    public function updateMany(array $updates): void;
}