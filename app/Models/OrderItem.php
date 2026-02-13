<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * OrderItem Model
 *
 * Represents a single service inside an order.
 */
class OrderItem extends Model
{
    use AuditLogTrait , BelongsToTenant;
    protected $fillable = [
        'order_id',
        'service_id',
        'quantity',
        'price',
        'total',
    ];

    /**
     * Order item belongs to order.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Order item belongs to service.
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}