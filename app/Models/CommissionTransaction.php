<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CommissionTransaction extends Model
{
    use BelongsToTenant , AuditLogTrait;

    protected $fillable = [
        'tenant_id',
        'order_id',
        'commission',
        'vat',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}