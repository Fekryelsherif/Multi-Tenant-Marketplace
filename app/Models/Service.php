<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Service Model
 *
 * Represents a service offered by a provider inside a tenant.
 */
class Service extends Model
{
    use BelongsToTenant , AuditLogTrait;

    protected $fillable = [
        'tenant_id',
        'provider_id',
        'category_id',
        'name',
        'base_price',
        'description',
        'is_active,'
    ];

    /**
     * Service belongs to a tenant.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Service belongs to a category.
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Service belongs to a service provider (user).
     */
    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    /**
     * Service has many order items.
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

   public function incrementUsage()
    {
        parent::increment('used');
    }

    public function decrementUsage()
    {
        parent::decrement('used');
    }

    public function coupons()
    {
        return $this->hasMany(Coupon::class);
    }

    public function images()
    {
        return $this->hasMany(ServiceImage::class);
    }

}
