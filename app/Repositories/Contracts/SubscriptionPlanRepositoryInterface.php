<?php

namespace App\Repositories\Contracts;

use App\Models\SubscriptionPlan;

interface SubscriptionPlanRepositoryInterface
{
    public function index(array $filters = [], int $perPage = 15);
    public function store(array $data): SubscriptionPlan;
    public function find(int $id): ?SubscriptionPlan;
    public function update(SubscriptionPlan $plan, array $data): SubscriptionPlan;
    public function delete(SubscriptionPlan $plan): bool;
}
