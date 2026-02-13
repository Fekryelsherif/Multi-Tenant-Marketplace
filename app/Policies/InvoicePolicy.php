<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Invoice;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->type === 'super_admin') {
            return true;
        }

        if ($user->type === 'tenant_admin' &&
            $user->tenant_id === $invoice->tenant_id
        ) {
            return true;
        }

        // If invoice belongs to order
        if ($invoice->order) {
            if ($user->type === 'customer' &&
                $invoice->order->customer_id === $user->id) {
                return true;
            }

            if ($user->type === 'service_provider' &&
                $invoice->order->provider_id === $user->id) {
                return true;
            }
        }

        // If invoice belongs to subscription
        if ($invoice->subscription) {
            if ($user->type === 'tenant_admin' &&
                $invoice->tenant_id === $user->tenant_id) {
                return true;
            }
        }

        return false;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->type, [
            'super_admin',
            'tenant_admin',
            'customer',
            'service_provider'
        ]);
    }
}
