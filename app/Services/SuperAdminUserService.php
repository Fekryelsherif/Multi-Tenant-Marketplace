<?php

namespace App\Services;

use App\Repositories\Contracts\SuperAdminUserRepositoryInterface;
use App\Models\User;

class SuperAdminUserService
{
    protected SuperAdminUserRepositoryInterface $repo;

    public function __construct(SuperAdminUserRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function createTenantAdmin(array $data): User
    {
        if ($this->repo->existsTenantAdmin($data['tenant_id'])) {
            throw new \Exception("Tenant already has a Tenant Admin");
        }

        return $this->repo->create($data);
    }

    public function create(array $data): User
    {
        return $this->repo->create($data);
    }

    public function list(array $filters = [], int $perPage = 15)
    {
        return $this->repo->paginate($filters, $perPage);
    }

    public function get(int $id): ?User
    {
        return $this->repo->find($id);
    }

    public function update(User $user, array $data): User
    {
        return $this->repo->update($user, $data);
    }

    public function delete(User $user)
    {
        return $this->repo->delete($user);
    }


    public function existsTenantAdmin(?int $tenantId)
{
    return $this->repo->existsTenantAdmin($tenantId);
}
}
