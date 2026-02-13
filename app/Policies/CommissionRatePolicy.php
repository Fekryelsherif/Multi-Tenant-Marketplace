<?php

namespace App\Policies;

use App\Models\User;

class CommissionRatePolicy
{
    public function viewAny(User $user): bool
    {
        //  super_admin can list users for their tenant
        if ($user->type === 'super_admin') {
            return true;
        }
        return false;
    }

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



        return false;

    }

    public function create(User $user): bool
    {
        return in_array($user->type, ['super_admin', 'tenant_admin']);
    }


public function update(User $user): bool
{
    // super_admin كامل الصلاحية
    if ($user->type === 'super_admin') {
        return true;
    }

    // tenant_admin يتم التحقق منه في Trait مسبقاً
    if ($user->type === 'tenant_admin') {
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
        return false;
    }
}
