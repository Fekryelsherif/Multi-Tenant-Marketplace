<?php

namespace App\Events;

use App\Models\TenantSubscription;
use Illuminate\Queue\SerializesModels;

class SubscriptionExpiredEvent
{
    use SerializesModels;

    public TenantSubscription $subscription;

    public function __construct(TenantSubscription $subscription)
    {
        $this->subscription = $subscription;
    }
}
