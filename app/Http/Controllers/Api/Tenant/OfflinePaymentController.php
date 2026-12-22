<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\TenantSubscription;
use App\Services\OfflinePaymentService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class OfflinePaymentController extends Controller
{
    public function __construct(
        protected OfflinePaymentService $offlineService
    ) {
        $this->middleware('auth:sanctum');
    }

    /**
     * Tenant admin requests offline payment for their own tenant's
     * subscription. A subscription id is required: previously it was
     * nullable and a request with no reference could be created and later
     * "marked paid" while activating nothing.
     */
    public function requestOffline(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tenant_subscription_id' => 'required|integer|exists:tenant_subscriptions,id',
            'phone' => 'required|string|max:32',
            'whatsapp' => 'nullable|string|max:32',
            'notes' => 'nullable|string|max:1000',
        ]);

        $subscription = TenantSubscription::withoutGlobalScopes()->findOrFail($data['tenant_subscription_id']);

        if (! PaymentService::userCanAccessSubscription($request->user(), $subscription)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        try {
            $offline = $this->offlineService->createRequest([
                'tenant_id' => $subscription->tenant_id,
                'tenant_subscription_id' => $subscription->id,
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
            'message' => 'Offline payment request created',
            'offline' => $offline,
            'currency' => 'EGP',
        ], 201);
    }
}
