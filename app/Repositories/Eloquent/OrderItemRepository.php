<?php

namespace App\Repositories\Eloquent;

use App\Models\OrderItem;
use App\Repositories\Contracts\OrderItemRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class OrderItemRepository implements OrderItemRepositoryInterface
{
    public function getByOrderId(int $orderId): Collection
    {
        return OrderItem::where('order_id', $orderId)->get();
    }

    public function updateMany(array $updates): void
    {
        foreach ($updates as $id => $data) {
            OrderItem::where('id', $id)->update($data);
        }
    }
}
