<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class CouponUsageService
{
    /**
     * Return the automatic service coupon only when this customer can
     * actually redeem it on a new/updated order. Previously OrderService
     * discounted every order and consumption failed after payment when
     * the customer had already redeemed the coupon.
     */
    public function eligibleCouponForOrder(
        int $tenantId,
        int $serviceId,
        int $customerId,
        ?int $excludeOrderId = null
    ): ?Coupon {
        return Coupon::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('service_id', $serviceId)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->where(function ($query) {
                $query->whereNull('usage_limit')
                    ->orWhereColumn('used', '<', 'usage_limit');
            })
            ->whereDoesntHave('usages', function ($query) use ($customerId, $excludeOrderId) {
                $query->where('user_id', $customerId);

                if ($excludeOrderId !== null) {
                    $query->where('order_id', '!=', $excludeOrderId);
                }
            })
            ->orderBy('id')
            ->first();
    }

    public function consumeCouponForOrder(Order $order): void
    {
        $coupon = Coupon::withoutGlobalScopes()
            ->where('tenant_id', $order->tenant_id)
            ->where('service_id', $order->service_id)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (! $coupon) {
            return;
        }

        $existingUsage = CouponUsage::where('coupon_id', $coupon->id)
            ->where('order_id', $order->id)
            ->exists();

        if ($existingUsage) {
            return;
        }

        $alreadyUsed = CouponUsage::where('coupon_id', $coupon->id)
            ->where('user_id', $order->customer_id)
            ->exists();

        // The discounted total has already been collected when this runs
        // from a signed Stripe webhook or an approved offline payment.
        // Never roll back a successful payment because a legacy order was
        // priced with a coupon the customer had already redeemed; future
        // orders are prevented from receiving that discount above.
        if ($alreadyUsed
            || ($coupon->usage_limit !== null && $coupon->used >= $coupon->usage_limit)) {
            Log::warning('Coupon discount was already priced into a paid order but cannot be consumed again.', [
                'coupon_id' => $coupon->id,
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'reason' => $alreadyUsed ? 'already_used_by_customer' : 'usage_limit_reached',
            ]);

            return;
        }

        CouponUsage::create([
            'coupon_id' => $coupon->id,
            'order_id' => $order->id,
            'user_id' => $order->customer_id,
        ]);

        $coupon->increment('used');
    }

    public function rollbackCouponForOrder(Order $order): void
    {
        $usage = CouponUsage::where('order_id', $order->id)->first();

        if (! $usage) {
            return;
        }

        $coupon = Coupon::withoutGlobalScopes()->find($usage->coupon_id);

        $usage->delete();

        if ($coupon && $coupon->used > 0) {
            $coupon->decrement('used');
        }
    }
}
