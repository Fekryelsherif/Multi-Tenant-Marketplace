<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Repositories\Contracts\SupportTicketRepositoryInterface;
use App\Services\SupportTicketService;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    protected SupportTicketService $service;
    protected SupportTicketRepositoryInterface $repo;

    public function __construct(SupportTicketService $service,SupportTicketRepositoryInterface $repo)
    {
        $this->service = $service;
        $this->repo = $repo;

    }
    public function create(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'subject' => 'nullable|string|max:255',
            'problem' => 'nullable|string',
            'suggestion' => 'nullable|string',
        ]);

        $payload = [
            'tenant_id' => $user->tenant_id,
            'fname' => $user->fname,
            'lname' => $user->lname,
            'email' => $user->email,
            'phone' => $user->phone,
            'subject' => $validated['subject'] ?? null,
            'problem' => $validated['problem'] ?? null,
            'suggestion' => $validated['suggestion'] ?? null,
        ];

        $ticket = $this->service->createTicketFromUser($payload);

        return response()->json(['message' => 'Your request has been received and will be reviewed shortly.', 'ticket' => $ticket], 201);
    }

    public function tenantAdminCreate(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'tenant_admin') {
            abort(403);
        }


        $validated = $request->validate([
            'subject' => 'nullable|string',
            'problem' => 'nullable|string',
            'suggestion' => 'nullable|string',
        ]);

        $payload = [
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'fname' => $user->fname,
            'lname' => $user->lname,
            'email' => $user->email,
            'phone' => $user->phone,
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'tenant' => [
                'name' => $user->tenant->name,
                'domain' => $user->tenant->domain,
            ],
            'subject' => $validated['subject'] ?? null,
            'problem' => $validated['problem'] ?? null,
            'suggestion' => $validated['suggestion'] ?? null,
        ];

        $ticket = $this->service->createTicketFromTenantAdmin($payload);

        return response()->json(['message' => 'Your request has been sent to platform administrators.', 'ticket' => $ticket], 201);
    }

    public function indexForTenant(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->type, ['tenant_admin','super_admin'])) abort(403);
        $tenantId = $user->type === 'super_admin' ? $request->query('tenant_id') : $user->tenant_id; if (!$tenantId) abort(422, 'tenant_id is required');
        $tickets = $this->service->listForTenantAdmin($tenantId, $request->query('per_page', 15));
        return response()->json($tickets);
    }

    public function myTickets(Request $request)
    {
        $user = $request->user();
        $tickets = $this->service->listForUser($user->id, $request->query('per_page', 15));
        return response()->json($tickets);
    }

    public function show(int $id,Request $request)
    {
        $ticket = $this->repo->find($id);
        if (!$ticket) abort(404);
        $this->authorize('view', $ticket);
        return response()->json($ticket);
    }

    public function listAllTickets(Request $request)
    {
        $user = $request->user();
        if ($user->type !== 'super_admin') {
            abort(403);
        }

        $tickets = $this->service->listAllTickets();

        return response()->json([
            'message' => 'All support tickets retrieved successfully',
            'tickets' => $tickets,
        ]);
    }
}
