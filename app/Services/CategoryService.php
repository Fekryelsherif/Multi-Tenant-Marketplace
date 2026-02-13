<?php

namespace App\Services;

use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\Category;

class CategoryService
{
    protected CategoryRepositoryInterface $repo;

    public function __construct(CategoryRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function list(int $tenantId,array $filters = [],int $perPage = 15): LengthAwarePaginator {
        return $this->repo->paginateForTenant(
            $tenantId,
            $filters,
            $perPage
        );
    }

    public function get(int $id): ?Category
    {
        return $this->repo->find($id);
    }

    public function create(array $data): Category
    {
        return $this->repo->create($data);
    }

    public function update(Category $category, array $data): Category
    {
        return $this->repo->update($category, $data);
    }

    public function delete(Category $category): bool
    {
        return $this->repo->delete($category);
    }
}
