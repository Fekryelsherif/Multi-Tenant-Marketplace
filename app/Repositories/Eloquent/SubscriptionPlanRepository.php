<?php

namespace App\Repositories\Eloquent;

use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;

class SubscriptionPlanRepository implements SubscriptionPlanRepositoryInterface
{
    public function index(array $filters = [], int $perPage = 15)
    {
        $query = SubscriptionPlan::query();

        if (!empty($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }

        return $query->paginate($perPage);
    }

    public function store(array $data): SubscriptionPlan
    {
        return SubscriptionPlan::create($data);
    }

    public function find(int $id): ?SubscriptionPlan
    {
        return SubscriptionPlan::find($id);
    }

    public function update(SubscriptionPlan $plan, array $data): SubscriptionPlan
    {
        $plan->update($data);
        return $plan;
    }

    public function delete(SubscriptionPlan $plan): bool
    {
        return $plan->delete();
    }
}
