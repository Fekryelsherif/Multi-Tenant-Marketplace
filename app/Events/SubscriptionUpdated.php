<?php

namespace App\Events;

use App\Models\TenantSubscription;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SubscriptionUpdated
{
    use Dispatchable, SerializesModels;

    public TenantSubscription $subscription;
    public string $action;

    public function __construct(TenantSubscription $subscription, string $action)
    {
        $this->subscription = $subscription;
        $this->action = $action; // 'renew' or 'cancel'
    }

    public function broadcastOn()
    {
        return ['subscription-updates-channel'];
    }

    public function broadcastAs()
    {
        return "subscription.{$this->action}";
    }
}
