<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CategoryPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
       // return in_array($user->type, ['tenant_admin','super_admin', 'service_provider','customer']);

       if ($user->type === 'super_admin') {
            return true;
        }

        if ($user->type === 'tenant_admin' ) {
            return true;
        }

        if ($user->type === 'service_provider' ) {
            return true;
        }

        if ($user->type === 'customer' ) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user): bool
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

        if ($user->type === 'customer' ) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->type, ['super_admin', 'tenant_admin', 'service_provider']);

    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Category $category): bool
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

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Category $category)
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
