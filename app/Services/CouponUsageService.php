<?php

namespace App\Services;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use Exception;

class CouponUsageService
{
    public function consumeCouponForOrder(Order $order): void
    {
        $coupon = Coupon::where('service_id', $order->service_id)
            ->where('is_active', true)
            ->first();

        if (!$coupon) {
            return;
        }

        if ($coupon->usage_limit !== null && $coupon->used >= $coupon->usage_limit) {
            throw new Exception('Coupon usage limit exceeded.');
        }

        $alreadyUsed = CouponUsage::where('coupon_id', $coupon->id)
            ->where('user_id', $order->customer_id)
            ->exists();

        if ($alreadyUsed) {
            throw new Exception('Coupon already used by this user.');
        }

        CouponUsage::create([
            'coupon_id' => $coupon->id,
            'order_id'  => $order->id,
            'user_id'   => $order->customer_id,
        ]);

        $coupon->increment('used');
    }

    public function rollbackCouponForOrder(Order $order): void
    {
        $usage = CouponUsage::where('order_id', $order->id)->first();

        if (!$usage) {
            return;
        }

        $coupon = Coupon::find($usage->coupon_id);

        $usage->delete();

        if ($coupon && $coupon->used > 0) {
            $coupon->decrement('used');
        }
    }
}
