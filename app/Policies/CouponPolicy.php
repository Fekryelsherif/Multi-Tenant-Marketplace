<?php

namespace App\Policies;

use App\Models\Coupon;
use App\Models\Service;
use App\Models\User;

class CouponPolicy
{
    public function viewAny(User $user): bool
    {
        // Any authenticated user in the same tenant can view coupons
        return in_array($user->type, ['super_admin', 'tenant_admin', 'service_provider', 'customer']);
    }

    public function view(User $user, Coupon $coupon): bool
    {
        if ($user->type === 'super_admin') {
            return true;
        }

        if ($user->type === 'tenant_admin') {
            return $user->tenant_id === $coupon->tenant_id;
        }

        if ($user->type === 'service_provider') {
            return $user->tenant_id === $coupon->tenant_id
                && $coupon->service_id !== null
                && $this->serviceBelongsToProvider($user->id, $coupon->service_id);
        }

        if ($user->type === 'customer') {
            return $user->tenant_id === $coupon->tenant_id;

        }

        return false;
    }

    public function create(User $user): bool
    {
        return in_array($user->type, ['super_admin','tenant_admin','service_provider'], true);
     }

    public function update(User $user, Coupon $coupon): bool
    {

        if ($user->type === 'super_admin') return true;
        if ($user->type === 'tenant_admin') return $user->tenant_id === $coupon->tenant_id;
        if ($user->type === 'service_provider') {
            return $user->tenant_id === $coupon->tenant_id
                && $coupon->service_id !== null
                && $this->serviceBelongsToProvider($user->id, $coupon->service_id);
        }
        return false;
    }


    public function delete(User $user, Coupon $coupon): bool
    {
        if ($user->type === 'super_admin') return true;
        if ($user->type === 'tenant_admin') return $user->tenant_id === $coupon->tenant_id;
        if ($user->type === 'service_provider') return $user->tenant_id === $coupon->tenant_id && $coupon->service_id !== null && $this->serviceBelongsToProvider($user->id, $coupon->service_id);
        return false;
    }

    protected function serviceBelongsToProvider(int $userId, int $serviceId): bool
    {
        $service = Service::find($serviceId);
        if (! $service) {
            return false;
        }
        return $service->provider_id === $userId;
    }
}