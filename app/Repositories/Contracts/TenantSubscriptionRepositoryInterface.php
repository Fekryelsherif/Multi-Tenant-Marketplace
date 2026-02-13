<?php

namespace App\Repositories\Contracts;

use App\Models\TenantSubscription;
use Illuminate\Support\Collection;

interface TenantSubscriptionRepositoryInterface
{
    public function create(array $data): TenantSubscription;
    public function find(int $id): ?TenantSubscription;
    public function update(TenantSubscription $subscription, array $data): TenantSubscription;
    public function delete(TenantSubscription $subscription);
    public function index();
    public function getAllExpiringSoon(int $daysBefore): Collection;
    public function getAllExpiredWithGrace(): Collection;
}
