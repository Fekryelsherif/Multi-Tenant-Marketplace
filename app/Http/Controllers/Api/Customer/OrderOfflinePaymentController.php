<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OfflinePaymentService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class OrderOfflinePaymentController extends Controller
{
    public function __construct(
        protected OfflinePaymentService $offlineService
    ) {
        $this->middleware('auth:sanctum');
    }

    /**
     * Customer requests offline payment for their own order.
     */
    public function requestOffline(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'phone' => 'required|string|max:32',
            'whatsapp' => 'nullable|string|max:32',
            'notes' => 'nullable|string|max:1000',
        ]);

        $order = Order::withoutGlobalScopes()->findOrFail($data['order_id']);

        if (! PaymentService::userCanAccessOrder($request->user(), $order)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        try {
            $offline = $this->offlineService->createRequest([
                // Tenant always comes from the order, never from the caller.
                'tenant_id' => $order->tenant_id,
                'order_id' => $order->id,
                'requested_by' => $request->user()->id,
                'phone' => $data['phone'],
                'whatsapp' => $data['whatsapp'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json([
            'message' => 'Offline payment request created for order',
            'offline' => $offline,
            'currency' => 'EGP',
        ], 201);
    }
}
