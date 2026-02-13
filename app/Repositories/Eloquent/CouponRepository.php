<?php

namespace App\Repositories\Eloquent;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Repositories\Contracts\CouponRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class CouponRepository implements CouponRepositoryInterface
{
    public function findByCode(string $code): ?Coupon
    {
        return Coupon::where('code', $code)->first();
    }

    public function create(array $data): Coupon
    {
        $allowed = Arr::only($data, [
            'tenant_id','service_id','code','type','value','usage_limit','starts_at','expires_at','is_active'
        ]);

        return Coupon::create($allowed);
    }

    public function incrementUsage(Coupon $coupon): void
    {
        $coupon->increment('used');
    }

    public function decrementUsage(Coupon $coupon): void
    {
        $coupon->decrement('used');
    }

    public function find(int $id): ?Coupon
    {
        return Coupon::find($id);
    }

    public function update(Coupon $coupon, array $data): Coupon
    {
        $coupon->update($data);
        return $coupon->refresh();
    }

    public function delete(Coupon $coupon): void
    {
        $coupon->delete();
    }

    public function paginate(array $filters = [], int $perPage = 15): array
    {
        $query = Coupon::query()->with('service','tenant');

        if (!empty($filters['tenant_id'])) {
            $query->where('tenant_id', $filters['tenant_id']);
        }

        if (!empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(fn($q) => $q->where('code', 'like', "%{$search}%"));
        }

        $p = $query->orderByDesc('created_at')->paginate($perPage);

        return [
            'items' => $p->items(),
            'meta' => [
                'total' => $p->total(),
                'per_page' => $p->perPage(),
                'current_page' => $p->currentPage(),
                'last_page' => $p->lastPage(),
            ]
        ];
    }

    public function indexUsageByCoupon(int $couponId): int
    {
        return CouponUsage::where('coupon_id', $couponId)->count();
    }

    public function recordUsage(int $couponId, int $userId, int $orderId, float $discountAmount): void
    {
        CouponUsage::create([
            'coupon_id' => $couponId,
            'user_id' => $userId,
            'order_id' => $orderId,
            'discount_amount' => $discountAmount,
        ]);
    }
}