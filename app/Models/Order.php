<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Order Model
 *
 * Represents a customer purchase order.
 */
class Order extends Model
{
    use BelongsToTenant , AuditLogTrait;

    protected $fillable = [
        'tenant_id','customer_id','service_id','provider_id',
        'base_price','commission','vat','discount','total_amount',
        'status','settlement_status','paid_at','settled_at',
        'payment_method','payment_status','notes','refund_requested_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'settled_at' => 'datetime',
        'refund_requested_at' => 'datetime',
    ];

    /**
     * Order belongs to tenant.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Order belongs to a customer.
     */
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Order belongs to a provider.
     */
    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    /**
     * Order may belong to a coupon.
     */
    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Order has many order items.
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Order has one payment.
     */
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * Order has one commission transaction.
     */
    public function commissionTransaction()
    {
        return $this->hasOne(CommissionTransaction::class);
    }

    /**
     * Order has one invoice.
     */
    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * Order has many coupon usages.
     */
    public function couponUsages()
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}