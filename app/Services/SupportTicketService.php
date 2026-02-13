<?php

// app/Services/SupportTicketService.php

namespace App\Services;

use App\Events\SupportTicketCreated;
use App\Helpers\TenantHelper;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\SupportTicketRepositoryInterface;
use Illuminate\Support\Facades\Auth;

class SupportTicketService
{
    protected SupportTicketRepositoryInterface $repo;

    public function __construct(SupportTicketRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function createTicketFromUser(array $payload): SupportTicket
    {
        $user = Auth::user();
        $tenant = Tenant::find($payload['tenant_id'] ?? $user->tenant_id);

        $tenantSnapshot = null;
        if ($tenant) {
            $tenantSnapshot = [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'domain' => $tenant->domain,
            ];
        }

        $data = [
            'tenant_id' => $tenant->id ?? null,
            'user_id' => $user->id ?? null,
            'user_fname' => $payload['fname'] ?? $user->fname ?? null,
            'user_lname' => $payload['lname'] ?? $user->lname ?? null,
            'user_email' => $payload['email'] ?? $user->email ?? null,
            'user_phone' => $payload['phone'] ?? $user->phone ?? null,
            'user_role' => $user->type ?? $payload['role'] ?? null,
            'subject' => $payload['subject'] ?? null,
            'problem' => $payload['problem'] ?? null,
            'suggestion' => $payload['suggestion'] ?? null,
            'tenant_snapshot' => $tenantSnapshot,
            'status' => 'open',
        ];

        $ticket = $this->repo->create($data);

        event(new SupportTicketCreated($ticket));

        return $ticket;
    }

    public function createTicketFromTenantAdmin(array $payload): SupportTicket
    {
        $tenant = TenantHelper::createIfMissing($payload['tenant'] ?? []);
        $admin = User::where('email', $payload['email'])->first();

        $data = [
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id ?? null,
            'user_fname' => $payload['fname'] ?? $admin->fname ?? null,
            'user_lname' => $payload['lname'] ?? $admin->lname ?? null,
            'user_email' => $payload['email'] ?? $admin->email ?? null,
            'user_phone' => $payload['phone'] ?? $admin->phone ?? null,
            'user_role' => 'tenant_admin',
            'subject' => $payload['subject'] ?? null,
            'problem' => $payload['problem'] ?? null,
            'suggestion' => $payload['suggestion'] ?? null,
            'tenant_snapshot' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'domain' => $tenant->domain,
            ],
            'status' => 'open',
        ];

        $ticket = $this->repo->create($data);

        event(new SupportTicketCreated($ticket));

        return $ticket;
    }

    public function listForTenantAdmin(int $tenantId, int $perPage = 15)
    {
        return $this->repo->paginateByTenant($tenantId, $perPage);
    }

    public function listForUser(int $userId, int $perPage = 15)
    {
        return $this->repo->paginateForUser($userId, $perPage);
    }

    public function updateTicket(SupportTicket $ticket, array $data): SupportTicket
    {
        return $this->repo->update($ticket, $data);
    }

    public function listAllTickets(): array
    {
        return $this->repo->all();
    }
}