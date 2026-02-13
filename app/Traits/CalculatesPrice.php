<?php

namespace App\Traits;

use App\Models\Coupon;

trait CalculatesPrice
{
    public function computePrice(float $basePrice, float $commissionRate, float $vatRate, ?Coupon $coupon = null): array
    {
        $commissionAmount = round($basePrice * ($commissionRate / 100), 2);
        $subtotal = round($basePrice + $commissionAmount, 2);

        $discountAmount = 0.00;
        if ($coupon) {
            if ($coupon->type === 'percentage') {
                $discountAmount = round($subtotal * ($coupon->value / 100), 2);
            } else {
                $discountAmount = round(min($coupon->value, $subtotal), 2);
            }
        }

        $afterDiscount = round($subtotal - $discountAmount, 2);
        $vatAmount = round($afterDiscount * ($vatRate / 100), 2);
        $total = round($afterDiscount + $vatAmount, 2);

        return [
            'base_price' => $basePrice,
            'commission_rate' => $commissionRate,
            'commission_amount' => $commissionAmount,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'after_discount' => $afterDiscount,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'total' => $total,
        ];
    }
}