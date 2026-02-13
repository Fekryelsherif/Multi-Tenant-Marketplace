<?php

namespace App\Repositories\Contracts;

use App\Models\Service;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ServiceRepositoryInterface
{
    public function paginateForTenant(
        int $tenantId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    public function find(int $id): ?Service;

    public function create(array $data): Service;

    public function update(Service $service, array $data): Service;

    public function delete(Service $service): bool;
}
