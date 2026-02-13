<?php

namespace App\Services;

use App\Repositories\Contracts\AuditLogRepositoryInterface;

class AuditLogService
{
    protected AuditLogRepositoryInterface $repo;

    public function __construct(AuditLogRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function search(array $filters)
    {
        return $this->repo->search($filters);
    }
}
