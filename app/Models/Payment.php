<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Payment Model
 *
 * Represents payment information for an order.
 */
class Payment extends Model
{
    use AuditLogTrait , BelongsToTenant;

   protected $fillable = [
        'tenant_id',
        'order_id',
        'tenant_subscription_id',
        'payment_intent_id',
        'payment_method',
        'status',
        'amount',
        'payment_data',
        'paid_at',
        
    ];

    protected $casts = [
        'order_id'               => 'integer',
        'tenant_subscription_id' => 'integer',
        'amount'                 => 'decimal:2',
        'payment_data'           => 'array',
        'paid_at'                => 'datetime',
    ];
    /**
     * Payment belongs to order.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Payment belongs to invoice.
     */
    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
