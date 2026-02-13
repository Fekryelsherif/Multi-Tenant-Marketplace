<?php

namespace App\Repositories\Contracts;

use App\Models\Coupon;

interface CouponRepositoryInterface
{
    public function findByCode(string $code): ?Coupon;

    public function create(array $data): Coupon;

    public function incrementUsage(Coupon $coupon): void;

    public function decrementUsage(Coupon $coupon): void;

    public function find(int $id): ?Coupon;

    public function update(Coupon $coupon, array $data): Coupon;

    public function delete(Coupon $coupon): void;

    public function paginate(array $filters = [], int $perPage = 15): array;

    public function indexUsageByCoupon(int $couponId): int;

    public function recordUsage(int $couponId, int $userId, int $orderId, float $discountAmount): void; 
}
