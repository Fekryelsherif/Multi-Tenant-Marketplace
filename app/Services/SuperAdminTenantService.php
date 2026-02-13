<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Repositories\Contracts\SuperAdminTenantRepositoryInterface;

class SuperAdminTenantService
{
   protected SuperAdminTenantRepositoryInterface $repo;

    public function __construct(SuperAdminTenantRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function index(int $perPage = 15)
    {
        return $this->repo->allPaginated($perPage);
    }

    public function show(int $id): ?TenantSubscription
    {
        return $this->repo->find($id);
    }

    public function updateStatus(TenantSubscription $subscription, string $status): TenantSubscription
    {
        return $this->repo->update($subscription, ['status' => $status]);
    }

    public function updatePaymentStatus(TenantSubscription $subscription, string $paymentStatus): TenantSubscription
    {
        return $this->repo->update($subscription, ['payment_status' => $paymentStatus]);
    }

    public function destroy(TenantSubscription $subscription): void
    {
        $this->repo->delete($subscription);
    }
}
