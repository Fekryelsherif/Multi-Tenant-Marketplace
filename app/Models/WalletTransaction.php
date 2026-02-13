<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * WalletTransaction
 *
 * Records credit/debit operations for tenant or user wallets.
 */
class WalletTransaction extends Model
{
    use BelongsToTenant , AuditLogTrait;

    protected $fillable = [
        'tenant_id',
        'provider_id',
        'order_id',
        'amount',
        'type',
        'status',
        'released_at',
    ];

    protected $casts = [
        'released_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
{
    return $this->belongsTo(\App\Models\Order::class);
}

}
