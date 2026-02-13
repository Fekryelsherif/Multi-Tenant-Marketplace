<?php

namespace App\Repositories\Contracts;
use Illuminate\Support\Collection;

use App\Models\User;

interface SuperAdminUserRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 15);
    public function find(int $id): ?User;
    public function create(array $data): User;
    public function update(User $user, array $data): User;
    public function delete(User $user): bool;
    public function existsTenantAdmin(int $tenantId): bool;
}
