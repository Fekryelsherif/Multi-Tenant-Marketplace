<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\TenantAdminRepositoryInterface;

class TenantAdminRepository implements TenantAdminRepositoryInterface
{
    public function create(array $data): User
    {
        return User::create($data);
    }

    public function find(int $id): ?User
    {
        return User::find($id);
    }
}