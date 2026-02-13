<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SubscriptionPlan;

class SubscriptionPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->type === 'super_admin';
    }

    public function view(User $user, SubscriptionPlan $plan): bool
    {
        return $user->type === 'super_admin';
    }

    public function create(User $user): bool
    {
        return $user->type === 'super_admin';
    }

    public function update(User $user, SubscriptionPlan $plan): bool
    {
        return $user->type === 'super_admin';
    }

    public function delete(User $user, SubscriptionPlan $plan): bool
    {
        return $user->type === 'super_admin';
    }
}
