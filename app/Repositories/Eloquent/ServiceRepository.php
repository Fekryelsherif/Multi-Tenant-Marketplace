<?php

namespace App\Repositories\Eloquent;

use App\Models\Service;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ServiceRepository implements ServiceRepositoryInterface
{
    public function paginateForTenant(
        int $tenantId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        return Service::with(['provider', 'category', 'images'])
            ->where('tenant_id', $tenantId)
            ->when(!empty($filters['search']), fn ($q) =>
                $q->where('name', 'like', "%{$filters['search']}%")
            )
            ->when(!empty($filters['min_price']), fn ($q) =>
                $q->where('base_price', '>=', $filters['min_price'])
            )
            ->when(!empty($filters['max_price']), fn ($q) =>
                $q->where('base_price', '<=', $filters['max_price'])
            )
            ->paginate($perPage);
    }

    public function find(int $id): ?Service
    {
        return Service::with(['provider', 'category', 'images'])->find($id);
    }

    public function create(array $data): Service
    {
        return Service::create($data);
    }

    public function update(Service $service, array $data): Service
    {
        $service->update($data);
        return $service->refresh();
    }

    public function delete(Service $service): bool
    {
        return (bool) $service->delete();
    }
}