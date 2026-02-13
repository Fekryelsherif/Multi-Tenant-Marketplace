<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\OfflinePaymentRepositoryInterface;
use App\Services\OfflinePaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MarkAsPaidController extends Controller
{
    public function __construct(
        protected OfflinePaymentRepositoryInterface $offlineRepo,
        protected OfflinePaymentService $offlineService
    ) {
        $this->middleware('auth:sanctum');
        $this->middleware(function($request, $next) {
            if ($request->user()->type !== 'super_admin') {
                abort(403, 'Forbidden');
            }
            return $next($request);
        });
    }

    // display all the offline requests
    public function getSubscription(): JsonResponse
    {
        if(auth()->user()->type !== 'super_admin') {
            return response()->json(['message' => 'Only super admins can view offline payment requests'], 403);
        }
        $offlines = $this->offlineService->subscriptionsIndex();
        return response()->json(['message' => 'All offline requests', 'offlines' => $offlines]);
    }

    public function markPaid(Request $request, int $offlineId): JsonResponse
    {
        $offline = $this->offlineRepo->find($offlineId);
        if (!$offline) {
            return response()->json(['message' => 'Offline request not found'], 404);
        }

        $data = $request->validate([
            'admin_note' => 'nullable|string',
            'admin_reference' => 'nullable|string',
        ]);

        $updated = $this->offlineService->markAsPaid($offline, [
            'admin_id' => $request->user()->id,
            'admin_note' => $data['admin_note'] ?? null,
            'admin_reference' => $data['admin_reference'] ?? null,
        ]);

        return response()->json([
            'message' => 'Offline request marked as paid',
            'offline' => $updated,
        ]);
    }
}