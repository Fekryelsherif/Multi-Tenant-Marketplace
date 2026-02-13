<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Services\OfflinePaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class OrderOfflinePaymentController extends Controller
{
    public function __construct(
        protected OfflinePaymentService $offlineService
    ) {
        $this->middleware('auth:sanctum');
    }

    /**
     * Customer requests offline payment for an order
     */
   public function requestOffline(Request $request): JsonResponse
{
    $data = $request->validate([
        'order_id' => 'required|integer|exists:orders,id',
        'phone'    => 'required|string',
        'whatsapp' => 'nullable|string',
        'notes'    => 'nullable|string',
    ]);

    $payload = [
        'tenant_id'    => $request->user()->tenant_id,
        'order_id'     => $data['order_id'],
        'requested_by' => $request->user()->id,
        'phone'        => $data['phone'],
        'whatsapp'     => $data['whatsapp'] ?? null,
        'notes'        => $data['notes'] ?? null,
    ];

    $offline = $this->offlineService->createRequest($payload);

    return response()->json([
        'message' => 'Offline payment request created for order',
        'offline' => $offline,
    ], 201);
}

}
