<?php

// app/Repositories/Contracts/SupportTicketRepositoryInterface.php

namespace App\Repositories\Contracts;

use App\Models\SupportTicket;
use Illuminate\Pagination\LengthAwarePaginator;

interface SupportTicketRepositoryInterface
{
    public function create(array $data): SupportTicket;
    public function find(int $id): ?SupportTicket;
    public function paginateByTenant(int $tenantId, int $perPage = 15): LengthAwarePaginator;
    public function paginateForUser(int $userId, int $perPage = 15): LengthAwarePaginator;
    public function update(SupportTicket $ticket, array $data): SupportTicket;
    public function all(): array;
}
