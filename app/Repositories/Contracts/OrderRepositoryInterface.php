<?php

namespace App\Repositories\Contracts;

use App\Models\Order;

interface OrderRepositoryInterface
{
    public function paginate(array $filters);
    public function paginateForCustomer(int $customerId, array $filters);
    public function find(int $id): ?Order;
    public function create(array $data): Order;
    public function update(Order $order, array $data): Order;
    public function delete(Order $order): void;

    public function requestRefund(Order $order, array $payload): Order;
    public function processRefund(Order $order): Order;
    public function getByIdForTenant(int $id, int $tenantId): ?Order;

}
