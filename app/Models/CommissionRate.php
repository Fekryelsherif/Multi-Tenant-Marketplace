<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use Illuminate\Database\Eloquent\Model;

class CommissionRate extends Model
{
    use AuditLogTrait;
    protected $fillable = [
        'tenant_id',
        'rate',
        'is_active',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}