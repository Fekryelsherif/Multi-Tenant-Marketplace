<?php

namespace App\Repositories\Contracts;

use App\Models\Tenant;

interface TenantRepositoryInterface
{
    public function create(array $data): Tenant;
    public function find(int $id): ?Tenant;
    public function findByDomain(string $domain): ?Tenant;
    public function update(Tenant $tenant, array $data);
    public function delete(Tenant $tenant);
    public function index();
}
