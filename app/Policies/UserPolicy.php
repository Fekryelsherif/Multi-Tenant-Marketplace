<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        // Tenant admin and super_admin can list users for their tenant
        return in_array($user->type, ['super_admin', 'tenant_admin']);
    }

    public function view(User $user, User $model): bool
    {
        if ($user->type === 'super_admin') {
            return true;
        }
        return $user->type === 'tenant_admin' && $user->tenant_id === $model->tenant_id;


    }

    public function create(User $user): bool
    {
        return in_array($user->type, ['super_admin', 'tenant_admin']);
    }

    // public function update(User $user, User $model): bool
    // {
    //     if ($user->type === 'super_admin') {
    //         return true;
    //     }
    //     if ($user->type === 'tenant_admin' ) {
    //       //  return $user->tenant_id === $model->tenant_id;
    //       return true;
    //     }
    //     return false;
    // }

public function update(User $user, User $model): bool
{
    // super_admin كامل الصلاحية
    if ($user->type === 'super_admin') {
        return true;
    }

    // tenant_admin يتم التحقق منه في Trait مسبقاً
    if ($user->type === 'tenant_admin') {
        return $user->tenant_id === $model->tenant_id && in_array($model->type, ['service_provider','customer'], true);
    }
    return false;
}


    public function delete(User $user, User $model): bool
    {
        if ($user->type === 'super_admin') {
            return true;
        }
        if ($user->type === 'tenant_admin') {
            return $user->tenant_id === $model->tenant_id && in_array($model->type, ['service_provider','customer'], true);
        }
        return false;
    }
}
