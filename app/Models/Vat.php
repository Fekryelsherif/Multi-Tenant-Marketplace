<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vat extends Model
{
    use BelongsToTenant;
    use HasFactory, AuditLogTrait;

    protected $fillable = [
        'tenant_id',
        'rate',
        'is_active'
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
