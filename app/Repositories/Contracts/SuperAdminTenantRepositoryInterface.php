<?php

namespace App\Repositories\Contracts;

use App\Models\Tenant;
use App\Models\TenantSubscription;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SuperAdminTenantRepositoryInterface
{
   public function allPaginated(int $perPage = 15): LengthAwarePaginator;
    public function find(int $id): ?TenantSubscription;
    public function update(TenantSubscription $subscription, array $data): TenantSubscription;
    public function delete(TenantSubscription $subscription): void;
}
