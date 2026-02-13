<?php

namespace App\Repositories\Eloquent;

use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Repositories\Contracts\SuperAdminTenantRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SuperAdminTenantRepository implements SuperAdminTenantRepositoryInterface
{
     public function allPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return TenantSubscription::with(['tenant', 'plan'])->paginate($perPage);
    }

    public function find(int $id): ?TenantSubscription
    {
        return TenantSubscription::with(['tenant', 'plan'])->find($id);
    }

    public function update(TenantSubscription $subscription, array $data): TenantSubscription
    {
        $subscription->update($data);
        return $subscription;
    }

    public function delete(TenantSubscription $subscription): void
    {
        $subscription->delete();
    }
}
