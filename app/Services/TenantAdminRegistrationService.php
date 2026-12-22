<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\TenantAdminRepositoryInterface;

class TenantAdminRegistrationService
{
    public function __construct(protected TenantAdminRepositoryInterface $repository) {}

    public function registerTenantAdmin(array $data): User
    {
        return $this->repository->create([
            'fname' => $data['fname'],
            'lname' => $data['lname'],
            'email' => $data['email'],
            'password' => bcrypt($data['password']),
             'phone' => $data['phone'] ?? null,
            'type' => 'tenant_admin',
            'tenant_id' => $data['tenant_id'],
        ]);
    }
}
