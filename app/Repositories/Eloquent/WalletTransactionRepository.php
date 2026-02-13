<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Models\WalletTransaction;
use App\Repositories\Contracts\WalletTransactionRepositoryInterface;
use Illuminate\Support\Collection;

class WalletTransactionRepository implements WalletTransactionRepositoryInterface
{
    public function create(array $data): WalletTransaction
    {
        return WalletTransaction::create($data);
    }

    public function update(WalletTransaction $wallet, array $data): WalletTransaction
    {
        $wallet->update($data);
        return $wallet;
    }

    public function getPendingReleases(): Collection
    {
        return WalletTransaction::where('status', 'pending')
            ->where('released_at', '<=', now())
            ->get();
    }

 public function getUserWallet(User $user)
{
    $query = WalletTransaction::query()->with('order');

    if ($user->type === 'tenant_admin') {
        $query->where('tenant_id', $user->tenant_id);
    }

    if ($user->type === 'service_provider') {
        $query->where('provider_id', $user->id);
    }

    if ($user->type === 'super_admin') {
        $query->where('type', 'super_admin');
    }

    return [
        'balance' => $query->where('status', 'completed')->sum('amount'),
        'transactions' => $query->latest()->paginate(20)
    ];
}


     public function getTenantWallet(int $tenantId)
    {
        return WalletTransaction::where('tenant_id', $tenantId)
            ->latest()
            ->paginate(20);
    }

   public function getProviderWallet(User $user)
{
    $query = WalletTransaction::query()
        ->where('type', 'provider')
        ->with('order');

    if ($user->type === 'service_provider') {
        $query->where('provider_id', $user->id);
    }

    return $query->latest()->paginate(20);
}

}
