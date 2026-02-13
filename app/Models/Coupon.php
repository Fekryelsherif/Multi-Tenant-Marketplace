<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Coupon Model
 *
 * Represents discount codes inside a tenant.
 */
class Coupon extends Model
{
    use BelongsToTenant , AuditLogTrait;

    protected $fillable = [
        'tenant_id',
        'code',
        'type',
        'value',
        'starts_at',
        'expires_at',
        'usage_limit',
        'used',
        'is_active',
        'service_id'

    ];

     protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Coupon belongs to tenant.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Coupon is applied to many orders.
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Coupon has many usages.
     */

    public function usages()
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function incrementUsage(string $field): void
    {
        $this->increment($field);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function isValidForTenant(int $tenantId): bool
    {
        if ($this->tenant_id !== $tenantId) {
            return false;
        }

        if (! $this->is_active) {
            return false;
        }

        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return false;
        }

        if ($this->usage_limit !== null && $this->used >= $this->usage_limit) {
            return false;
        }

        return true;
    }

}
