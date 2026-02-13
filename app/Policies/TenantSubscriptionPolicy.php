<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TenantSubscription;

class TenantSubscriptionPolicy
{
    public function renew(User $user, TenantSubscription $subscription): bool
    {
        if($user->type === 'super_admin') {
            return true;
        }
        if($user->type === 'tenant_admin') {
            return true;
        }
        return false;
    }

    public function cancel(User $user, TenantSubscription $subscription): bool
    {
        if($user->type === 'super_admin') {
            return true;
        }
        if($user->type === 'tenant_admin') {
            return true;
        }
        return false;
      }

      public function viewAny(User $user): bool
    {
       if ($user->type === 'super_admin') {
            return true;
        }
        return false;
    }

    public function view(User $user, TenantSubscription $subscription): bool
    {
       if ($user->type === 'super_admin') {
            return true;
        }
        return false;
    }

    public function update(User $user, TenantSubscription $subscription): bool
    {
        if ($user->type === 'super_admin') {
            return true;
        }
        return false;
    }

    public function delete(User $user, TenantSubscription $subscription): bool
    {
        if ($user->type === 'super_admin') {
            return true;
        }
        return false;
    }
}
