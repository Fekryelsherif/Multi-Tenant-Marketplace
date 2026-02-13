<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Category Model
 *
 * Represents a category under which services are grouped.
 */
class Category extends Model
{
    use BelongsToTenant, AuditLogTrait;

    protected $fillable = [
        'name',
        'description',
        'tenant_id',
    ];

    /**
     * Category belongs to a tenant.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Category has many services.
     */
    public function services()
    {
        return $this->hasMany(Service::class);
    }
}
