<?php

namespace App\Models;

use App\Models\SubscriptionPlan;
use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class TenantSubscription extends Model
{
    use BelongsToTenant;
    use HasFactory, AuditLogTrait, Notifiable;

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'status',
        'payment_method',
        'payment_status',
        'auto_renew',
        'start_date',
        'end_date',
        'payment_data',
        'reminder_sent_at',
        'grace_end_date'

    ];

    protected $casts = [
        'payment_data' => 'array',
        'auto_renew' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
        'reminder_sent_at' => 'date',
        'grace_end_date' => 'date',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function offlinePayment()
    {
        return $this->hasOne(OfflinePayment::class);
    }
}
