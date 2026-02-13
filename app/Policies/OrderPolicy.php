<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Order;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        if ($user->type === 'super_admin') return true;
        if ($user->type === 'customer' && $order->customer_id === $user->id) return true;
        if (in_array($user->type, ['tenant_admin','service_provider']) && $user->tenant_id === $order->tenant_id) return true;
        return false;
    }

    public function update(User $user, Order $order): bool
    {
        if ($user->type === 'super_admin') return true;

        if ($user->type === 'tenant_admin' && $user->tenant_id === $order->tenant_id) return true;

        if ($user->type === 'service_provider') {
            if ($order->service_provider_id === $user->id) return true;
        }

        if ($user->type === 'customer' && $order->customer_id === $user->id) return true;

        return false;
    }

    public function create(User $user): bool
    {
        return in_array($user->type, ['super_admin','tenant_admin','customer','service_provider']);
    }

    public function delete(User $user, Order $order): bool
    {
        return $this->update($user, $order);
    }

   public function requestRefund(User $user, Order $order): bool
    {
        if ($user->type === 'super_admin') return true;
        if ($user->type === 'customer' && $order->customer_id === $user->id) return true;
        if ($user->tenant_id === $order->tenant_id && in_array($user->type, ['tenant_admin','service_provider'])) return true;
        return false;
    }

    public function processRefund(User $user, Order $order): bool
    {
        if ($user->type === 'super_admin') return true;
        if ($user->type === 'tenant_admin' && $user->tenant_id === $order->tenant_id) return true;
        return false;
    }
}
