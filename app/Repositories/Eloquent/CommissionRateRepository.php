<?php

namespace App\Repositories\Eloquent;
use App\Models\CommissionRate;
use App\Models\User;
use App\Repositories\Contracts\CommissionRateRepositoryInterface;

class CommissionRateRepository implements CommissionRateRepositoryInterface
{
    public function index(array $filters = [], int $perPage = 15)
    {
        $query = CommissionRate::with('tenant');

        if (!empty($filters['tenant_id'])) {
            $query->where('tenant_id', $filters['tenant_id']);
        }

        return $query->paginate($perPage);
    }

    public function store(array $data): CommissionRate
    {
        return CommissionRate::create($data);
    }

    public function find(int $id): ?CommissionRate
    {
        return CommissionRate::find($id);
    }

    public function update(CommissionRate $rate, array $data): CommissionRate
    {
        $rate->update($data);
        return $rate;
    }

    public function delete(CommissionRate $rate): bool
    {
        return $rate->delete();
    }
}
