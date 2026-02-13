<?php

namespace App\Repositories\Eloquent;

use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderRepository implements OrderRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Order::query();

        if (!empty($filters['tenant_id'])) {
            $query->where('tenant_id', $filters['tenant_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['provider_id'])) {
            $query->where('provider_id', $filters['provider_id']);
        }

        if (!empty($filters['search'])) {
            $q = $filters['search'];
            $query->where(function ($qry) use ($q) {
                $qry->where('id', $q)
                    ->orWhere('notes', 'like', "%{$q}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? $perPage);

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function paginateForCustomer(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $filters['customer_id'] = $customerId;
        return $this->paginate($filters, $perPage);
    }

    public function create(array $data): Order
    {
        return Order::create($data);
    }

   public function find(int $id): ?Order
    {
        return Order::with(['items','tenant','customer','provider','invoice'])->find($id);
    }

    public function update(Order $order, array $data): Order
    {
        $order->update($data);
        return $order->refresh();
    }

    public function delete(Order $order): void
    {
        $order->delete();
    }

    public function requestRefund(Order $order, array $payload): Order
    {
        return DB::transaction(function () use ($order, $payload) {
            $order->update([
                'status' => 'refund_requested',
                'refund_requested_at' => now(),
                'refund_reason' => $payload['reason'] ?? null,
            ]);
            return $order->refresh();
        });
    }

    public function processRefund(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order->update([
                'status' => 'refunded',
                'refunded_at' => now(),
            ]);
            return $order->refresh();
        });
    }

    public function getByIdForTenant(int $id, int $tenantId): ?Order
    {
        return Order::with(['items','invoice'])->where('id', $id)->where('tenant_id', $tenantId)->first();
    }

    
}
