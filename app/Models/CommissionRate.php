<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CommissionRate extends Model
{
    use BelongsToTenant;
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