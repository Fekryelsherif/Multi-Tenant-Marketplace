<?php

namespace App\Services;

use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryInterface;
use Illuminate\Support\Str;

class CouponService
{
    protected CouponRepositoryInterface $repo;

    public function __construct(CouponRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function findByCode(string $code): ?Coupon
    {
        return $this->repo->findByCode($code);
    }

    public function create(array $data): Coupon
    {
        if (empty($data['code'])) {
            $data['code'] = strtoupper(Str::random(8));
        }

        return $this->repo->create($data);
    }

    public function incrementUsage(Coupon $coupon): void
    {
        $this->repo->incrementUsage($coupon);
    }

    public function decrementUsage(Coupon $coupon): void
    {
        $this->repo->decrementUsage($coupon);
    }

    public function find(int $id): ?Coupon
    {
        return $this->repo->find($id);
    }

    public function update(Coupon $coupon, array $data): Coupon
    {
        return $this->repo->update($coupon, $data);
    }

    public function delete(Coupon $coupon): void
    {
        $this->repo->delete($coupon);
    }

    public function paginate(array $filters = [], int $perPage = 15): array
    {
        return $this->repo->paginate($filters, $perPage);
    }

    public function indexUsageByCoupon(int $couponId): int
    {
        return $this->repo->indexUsageByCoupon($couponId);
    }


    public function applyCouponToOrder(Coupon $coupon, float $orderSubtotal, int $userId, int $orderId): array
    {
        if (! $coupon->isValidForTenant($coupon->tenant_id)) {
            return ['ok' => false, 'message' => 'Coupon invalid or expired'];
        }

        $discount = 0.0;
        if ($coupon->type === 'percentage') {
            $discount = round($orderSubtotal * ($coupon->value / 100), 2);
        } else {
            $discount = round(min($coupon->value, $orderSubtotal), 2);
        }

        $this->repo->recordUsage($coupon->id, $userId, $orderId, $discount);
        $this->repo->incrementUsage($coupon);

        return ['ok' => true, 'discount' => $discount];
    }
}
