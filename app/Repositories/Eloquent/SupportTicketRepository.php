<?php

namespace App\Repositories\Eloquent;

use App\Models\SupportTicket;
use App\Repositories\Contracts\SupportTicketRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class SupportTicketRepository implements SupportTicketRepositoryInterface
{
    public function create(array $data): SupportTicket
    {
        return SupportTicket::create($data);
    }

    public function find(int $id): ?SupportTicket
    {
        return SupportTicket::find($id);
    }

    public function paginateByTenant(int $tenantId, int $perPage = 15): LengthAwarePaginator
    {
        return SupportTicket::where('tenant_id', $tenantId)->latest()->paginate($perPage);
    }

    public function paginateForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return SupportTicket::where('user_id', $userId)->latest()->paginate($perPage);
    }

    public function update(SupportTicket $ticket, array $data): SupportTicket
    {
        $ticket->update($data);
        return $ticket->refresh();
    }

    public function all(): array
    {
        return SupportTicket::all()->toArray();
    }
}
