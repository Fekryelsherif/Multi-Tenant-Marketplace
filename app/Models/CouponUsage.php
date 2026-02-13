<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CouponUsage extends Model
{
    use BelongsToTenant , AuditLogTrait;
        protected $fillable = ['coupon_id','order_id','user_id'];
   

    /**
     * Coupon usage belongs to coupon.
     */
    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Coupon usage belongs to user.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Coupon usage belongs to order.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
