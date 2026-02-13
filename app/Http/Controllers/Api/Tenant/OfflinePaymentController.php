<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Services\OfflinePaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class OfflinePaymentController extends Controller
{
    public function __construct(
        protected OfflinePaymentService $offlineService
    ) {
        $this->middleware('auth:sanctum');
    }

    public function requestOffline(Request $request): JsonResponse
{
    $data = $request->validate([
        'tenant_subscription_id' => 'nullable|integer|exists:tenant_subscriptions,id',
        'phone' => 'required|string',
        'whatsapp' => 'nullable|string',
        'notes' => 'nullable|string',
    ]);

    $payload = [
        'tenant_id'       => $request->user()->tenant_id,
        'tenant_subscription_id' => $data['tenant_subscription_id'] ?? null,
        'requested_by'    => $request->user()->id,
        'phone'           => $data['phone'],
        'whatsapp'        => $data['whatsapp'] ?? null,
        'notes'           => $data['notes'] ?? null,
    ];

    $offline = $this->offlineService->createRequest($payload);

    return response()->json([
        'message' => 'Offline payment request created',
        'offline' => $offline,
    ], 201);
}

}