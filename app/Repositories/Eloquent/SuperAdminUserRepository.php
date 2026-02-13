<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\SuperAdminUserRepositoryInterface;

class SuperAdminUserRepository implements SuperAdminUserRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 15)
    {
        $query = User::query();

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('fname', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('lname', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('email', 'like', '%' . $filters['search'] . '%');
            });
        }

        return $query->paginate($perPage);
    }

    public function find(int $id): ?User
    {
        return User::find($id);
    }

    public function create(array $data): User
    {
        $data['password'] = bcrypt($data['password']);
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        if (isset($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        }
        $user->update($data);
        return $user;
    }

    public function delete(User $user): bool
{
    return $user->delete() ? true : false;
}



    public function existsTenantAdmin(?int $tenantId): bool
{
    return User::where('type', 'tenant_admin')
        ->when($tenantId, fn($q) => $q->where('tenant_id', $tenantId))
        ->exists();
}


}
