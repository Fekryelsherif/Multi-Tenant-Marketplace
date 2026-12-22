<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\OfflinePayment;
use App\Models\Tenant;
use App\Repositories\Contracts\OfflinePaymentRepositoryInterface;
use App\Services\OfflinePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderMarkAsPaidController extends Controller
{
    public function __construct(
        protected OfflinePaymentRepositoryInterface $offlineRepo,
        protected OfflinePaymentService $offlineService
    ) {
        $this->middleware('auth:sanctum');

        // Only super admin can access this
        $this->middleware(function($request, $next) {
            if ($request->user()->type !== 'tenant_admin') {
                abort(403, 'Forbidden');
            }
            return $next($request);
        });
    }


   public function index(Request $request): JsonResponse
{
    $tenant_admin = auth()->user();

    // Only tenant_admin allowed
    if ($tenant_admin->type !== 'tenant_admin') {
        return response()->json([
            'message' => 'Only tenant admins can view offline payment requests'
        ], 403);
    }

    // Tenant domain check
    $tenant = Tenant::find($tenant_admin->tenant_id);

    if (!$tenant) {
        abort(403, 'Tenant not found');
    }


    // Get offline requests BELONGING ONLY to this tenant
    $offlines = $this->offlineService->ordersIndex()
        ->where('tenant_id', $tenant_admin->tenant_id)
        ->values();

    return response()->json([
        'message'  => 'Pending offline payment requests',
        'offlines' => $offlines,
    ]);


        return response()->json([
            'message'  => 'All offline requests',
            'offlines' => $this->offlineService->index(),
        ]);
    }

    /**
     * Mark offline payment as paid (admin)
     */
    public function markPaid(Request $request, int $offlineId): JsonResponse
    {
        $offline = OfflinePayment::withoutGlobalScopes()->find($offlineId);

        if (!$offline) {
            return response()->json(['message' => 'Offline request not found'], 404);
        }

        $tenant_admin = $request->user();

        if($tenant_admin->type != 'tenant_admin'){
            return response()->json([
                'message' => 'Only tenant admins can mark offline payments as paid'
            ], 403);
        }

            $tenant = Tenant::find($tenant_admin->tenant_id);

            if (!$tenant) {
                abort(403, 'Tenant not found');
            }



        if ($tenant_admin->tenant_id !== $offline->tenant_id) {
            return response()->json([
                'message' => 'You are not allowed to mark this payment as paid'
            ], 403);
        }

        // Tenant admins settle order payments only; subscription offline
        // payments are settled by the super admin.
        if (!$offline->order_id) {
            return response()->json([
                'message' => 'Only order offline payments can be marked paid here'
            ], 403);
        }

        $data = $request->validate([
            'admin_note'       => 'nullable|string',
            'admin_reference'  => 'nullable|string',
        ]);

        try {
            // Idempotent: marking an already-paid request returns it
            // unchanged with no repeated side effects.
            $updated = $this->offlineService->markAsPaid($offline, [
                'admin_id'        => $request->user()->id,
                'admin_note'      => $data['admin_note'] ?? null,
                'admin_reference' => $data['admin_reference'] ?? null,
            ]);
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json([
            'message' => 'Offline request marked as paid',
            'offline' => $updated,
        ], 200);
    }
}
