<?php

namespace App\Repositories\Contracts;

use App\Models\User;

interface TenantAdminRepositoryInterface
{
    public function create(array $data): User;
    public function find(int $id): ?User;
}
