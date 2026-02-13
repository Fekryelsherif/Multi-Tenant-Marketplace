<?php

namespace App\Repositories\Contracts;
use App\Models\CommissionRate;
use App\Models\User;

interface CommissionRateRepositoryInterface
{
    public function index(array $filters = [], int $perPage = 15);
    public function store(array $data): CommissionRate;
    public function find(int $id): ?CommissionRate;
    public function update(CommissionRate $rate, array $data): CommissionRate;
    public function delete(CommissionRate $rate): bool;
}
