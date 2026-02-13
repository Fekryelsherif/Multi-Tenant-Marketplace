<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Service;

class ServicePolicy
{
    /**
     * Determine whether the user can view any services.
     */
    public function viewAny(User $user): bool
    {
        // Any authenticated user in the same tenant can view services
        return in_array($user->type, ['super_admin', 'tenant_admin', 'service_provider', 'customer']);
    }

    /**
     * Determine whether the user can view the service.
     */
    public function view(User $user)
    {
        if ($user->type === 'super_admin') {
            return true;
        }


         if ($user->type === 'tenant_admin' ) {
            return true;
        }

       // return $user->tenant_id === $service->tenant_id;

         if ($user->type === 'service_provider' ) {
            return true;
        }
        if ($user->type === 'customer' ) {
            return true;
        }
        return false;

       // return $user->tenant_id === $service->tenant_id;
    }

    /**
     * Determine whether the user can create services.
     */
    public function create(User $user): bool
    {
        // Service providers and tenant admins can create services
        return in_array($user->type, ['tenant_admin', 'service_provider','super_admin']);
    }

    /**
     * Determine whether the user can update the service.
     */
    public function update(User $user): bool
    {
      if ($user->type === 'super_admin') {
            return true;
        }


         if ($user->type === 'tenant_admin' ) {
            return true;
        }

         if ($user->type === 'service_provider' ) {
            return true;
        }
        return false;
    }


    public function delete(User $user): bool
    {
       if ($user->type === 'super_admin') {
            return true;
        }


         if ($user->type === 'tenant_admin' ) {
            return true;
        }
         if ($user->type === 'service_provider' ) {
            return true;
        }
        return false;
    }
}
