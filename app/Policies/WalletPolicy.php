<?php
namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class WalletPolicy
{
    use HandlesAuthorization;

    public function view(User $user, $walletTransaction)
    {
        return match($user->type) {
            'super_admin' => $walletTransaction->type === 'super_admin',
            'tenant_admin' => $walletTransaction->tenant_id === $user->tenant_id && $walletTransaction->type === 'tenant',
            'provider' => $walletTransaction->provider_id === $user->id && $walletTransaction->type === 'provider',
            default => false
        };
    }

   public function viewAny(User $user)
{
    return in_array($user->type, ['tenant_admin', 'service_provider', 'super_admin']);
}


    public function viewTenantWallet(User $user)
    {
        if ($user->type === 'super_admin') {
            return true;
        }

        if ($user->type === 'tenant_admin') {
            return true;
        }

        return false;

    }

  public function viewProviderWallet(User $user, User $requestedUser)
{
    if ($user->type === 'super_admin') {
        return true;
    }

    if ($user->type === 'service_provider' && $user->id === $requestedUser->id) {
        return true;
    }

    return false;
}


}