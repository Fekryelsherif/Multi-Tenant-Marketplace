<?php

namespace App\Services;

use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\User;

class UserService
{
    protected UserRepositoryInterface $repo;

    public function __construct(UserRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function list(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repo->paginate($filters, $perPage);
    }

    public function providers(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repo->Providers($perPage);
    }

    public function customers(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repo->customers($perPage);
    }

    public function get(int $id): ?User
    {
        return $this->repo->find($id);
    }

    public function create(array $data): User
    {
        if (isset($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        }
        return $this->repo->create($data);
    }

    public function update(User $user, array $data): User
    {
        return $this->repo->update($user, $data);
    }

    public function delete(User $user): bool
    {
        return $this->repo->delete($user);
    }
}