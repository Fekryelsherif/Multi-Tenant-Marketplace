<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use HasFactory, AuditLogTrait;
    protected $fillable = [
        'name',
        'price',
        'duration_in_days',
        'description',
        'is_active',
    ];

    public function subscriptions()
    {
        return $this->hasMany(TenantSubscription::class);
    }
}