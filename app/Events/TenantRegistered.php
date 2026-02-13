<?php

namespace App\Events;

use App\Models\Tenant;
use App\Models\TenantSubscription;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TenantRegistered
{
    use Dispatchable, SerializesModels;

    public Tenant $tenant;
    public TenantSubscription $subscription;

    public function __construct(Tenant $tenant, TenantSubscription $subscription)
    {
        $this->tenant = $tenant;
        $this->subscription = $subscription;
    }

    public function broadcastOn()
    {
        return ['tenant-registration-channel'];
    }

    public function broadcastAs()
    {
        return 'tenant.registered';
    }
}
