<?php

namespace App\Services;
use App\Models\CommissionRate;
use App\Models\User;
use App\Repositories\Contracts\CommissionRateRepositoryInterface;

class CommissionRateService
{
    protected CommissionRateRepositoryInterface $repo;

    public function __construct(CommissionRateRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function index(array $filters, int $perPage)
    {
        return $this->repo->index($filters, $perPage);
    }

    public function store(array $data): CommissionRate
    {
        return $this->repo->store($data);
    }

    public function find(int $id): ?CommissionRate
    {
        return $this->repo->find($id);
    }

    public function update(CommissionRate $rate, array $data): CommissionRate
    {
        return $this->repo->update($rate, $data);
    }

    public function delete(CommissionRate $rate): bool
    {
        return $this->repo->delete($rate);
    }
}
