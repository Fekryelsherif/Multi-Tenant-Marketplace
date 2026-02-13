<?php

namespace App\Policies;

use App\Models\User;

class PaymentPolicy
{
    public function viewTenantPayments(User $user, int $tenantId)
    {
        if ($user->type === 'super_admin') {
            return true;
        }

        if ($user->type === 'tenant_admin'&& $user->tenant_id === $tenantId) {
            return true;
        }

        return false;
    }
}
