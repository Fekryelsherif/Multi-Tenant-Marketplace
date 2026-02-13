<?php

namespace App\Services;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;

class SubscriptionPlanService
{
    protected SubscriptionPlanRepositoryInterface $repo;

    public function __construct(SubscriptionPlanRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function index(array $filters, int $perPage)
    {
        return $this->repo->index($filters, $perPage);
    }

    public function store(array $data): SubscriptionPlan
    {
        return $this->repo->store($data);
    }

    public function find(int $id): ?SubscriptionPlan
    {
        return $this->repo->find($id);
    }

    public function update(SubscriptionPlan $plan, array $data): SubscriptionPlan
    {
        return $this->repo->update($plan, $data);
    }

    public function delete(SubscriptionPlan $plan): bool
    {
        return $this->repo->delete($plan);
    }
}
