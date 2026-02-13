<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use BelongsToTenant;

    protected $fillable = [
       'tenant_id',
        'user_id',
        'action',
        'model',
        'model_id',
        'before_data',
        'after_data',
    ];

    /**
     * Log belongs to tenant.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Log belongs to user.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
