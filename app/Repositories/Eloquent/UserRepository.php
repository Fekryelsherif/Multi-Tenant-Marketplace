<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
{
    $user = auth()->user();

    $query = User::query();
    $query->where('id', '!=', $user->id);

    if ($user->type === 'tenant_admin') {
        $query->where('tenant_id', $user->tenant_id);
    }

    if ($user->type === 'super_admin') {
        $tenantFromHeader = request()->header('X-Tenant-ID');

        if ($tenantFromHeader) {
            $query->where('tenant_id', $tenantFromHeader);
        }
    }


    if (!empty($filters['type'])) {
        $query->where('type', $filters['type']);
    }

    if (!empty($filters['search'])) {
        $query->where(function ($q) use ($filters) {
            $q->where('fname', 'like', '%'.$filters['search'].'%')
              ->orWhere('lname', 'like', '%'.$filters['search'].'%')
              ->orWhere('email', 'like', '%'.$filters['search'].'%');
        });
    }

    if ($user->type === 'super_admin' && !empty($filters['tenant_id'])) {
        $query->where('tenant_id', $filters['tenant_id']);
    }

    return $query->paginate($perPage);
}

  public function Providers(int $perPage = 15): LengthAwarePaginator
{
    return $this->paginate(['type' => 'service_provider'], $perPage);
}

public function customers(int $perPage = 15): LengthAwarePaginator
{
    return $this->paginate(['type' => 'customer'], $perPage);
}



    public function find(int $id): ?User
    {
        return User::find($id);
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
       if (isset($data['password'])) {
        $user->password = bcrypt($data['password']);
        unset($data['password']);
    }
        $user->fill($data);
        $user->save();

        return $user;
    }

    public function delete(User $user): bool
    {
        return (bool) $user->delete();
    }
}