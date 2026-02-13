<?php

namespace App\Repositories\Contracts;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface WalletTransactionRepositoryInterface
{
    public function create(array $data): WalletTransaction;
    public function update(WalletTransaction $wallet, array $data): WalletTransaction;
    public function getPendingReleases():Collection;
    public function getUserWallet(User $user);

    public function getTenantWallet(int $tenantId);

    public function getProviderWallet(User $user);

}
