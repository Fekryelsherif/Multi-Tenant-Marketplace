<?php
namespace App\Policies;

use App\Models\User;
use App\Models\Vat;

class VatPolicy
{

    public function viewAny(User $user)
    {
       if ($user->type === 'super_admin') {
            return true;
        }
        return false;
    }

    public function view(User $user, Vat $vat)
    {
        if ($user->type === 'super_admin') {
            return true;
        }
        if($user->type === 'tenant_admin' ) {
            return true;
        }
        return false;
    }

    public function create(User $user)
    {
        return in_array($user->type, ['tenant_admin', 'super_admin']);
    }

    public function update(User $user, Vat $vat)
    {
        if ($user->type === 'super_admin') {
            return true;
        }
        if($user->type === 'tenant_admin' ) {
            return true;
        }
        return false;
    }

    public function delete(User $user, Vat $vat)
    {
        if ($user->type === 'super_admin') {
            return true;
        }
        if($user->type === 'tenant_admin' ) {
            return true;
        }
        return false;
    }
}
