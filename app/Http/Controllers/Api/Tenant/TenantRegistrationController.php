<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTenantRegistrationRequest;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Services\TenantRegistrationService;
use App\Traits\ResolvesTenantId;
//use Illuminate\Support\Facades\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenantRegistrationController extends Controller
{
    use ResolvesTenantId;
    protected TenantRegistrationService $service;

    public function __construct(TenantRegistrationService $service)
    {
        $this->service = $service;
    }


    public function register(StoreTenantRegistrationRequest $request): JsonResponse
    {
        $tenantData = $request->validatedTenant();
        $planId = (int) $request->input('plan_id');
        $paymentMethod = $request->input('payment_method');
        $autoRenew = (bool) $request->input('auto_renew', false);

        $result = $this->service->registerTenantWithSubscription(
            $tenantData,
            $planId,
            $paymentMethod,
            $autoRenew
        );

        return response()->json([
            'message' => 'Tenant registered successfully',
            'tenant_id' => $result['tenant']['id'],
            'subscription_id' => $result['subscription']['id'],
            'payment' => $result['payment'],
        ], 201);


    }


    public function renew(Request $request, TenantSubscription $subscription): JsonResponse
    {
        $tenantResolve = $this->resolveTenantIdForStore($request);
        if (isset($tenantResolve['error'])) {
            return response()->json(['message' => $tenantResolve['error']], $tenantResolve['status']);
        }

        if ((int)$subscription->tenant_id !== (int)$tenantResolve['tenant_id']) {
            return response()->json(['message' => 'Unauthorized subscription access'], 403);
        }

        $this->authorize('renew', $subscription);

        $paymentMethod = $request->input('payment_method', 'stripe');
        $autoRenew = (bool) $request->input('auto_renew', false);
        $updated = $this->service->renew($subscription, $paymentMethod, $autoRenew);

        return response()->json([
            'message' => 'Subscription renewed successfully',
            'subscription' => $updated
        ]);
    }


    public function cancel(Request $request,TenantSubscription $subscription): JsonResponse
    {
        $tenantResolve = $this->resolveTenantIdForStore($request);
        if (isset($tenantResolve['error'])) {
            return response()->json(['message' => $tenantResolve['error']], $tenantResolve['status']);
        }

        if ((int)$subscription->tenant_id !== (int)$tenantResolve['tenant_id']) {
            return response()->json(['message' => 'Unauthorized subscription access'], 403);
        }
        $this->authorize('cancel', $subscription);

        $updated = $this->service->cancel($subscription);

        return response()->json([
            'message' => 'Subscription cancelled successfully',
            'subscription' => $updated
        ]);
    }

    public function getReminders(Request $request)
    {
        if ($request->user()->type !== 'super_admin') abort(403);
        $this->service->sendExpiringReminders(); $reminders = [];
        return response()->json([
            'message' => 'Expiring subscriptions retrieved successfully',
            'data' => $reminders,
            'status' => 200
        ], 200);
    }

    public function getExpired(Request $request)
    {
        if ($request->user()->type !== 'super_admin') abort(403);
        $this->service->expireSubscriptions(); $expired = [];
        return response()->json([
            'message' => 'Expired subscriptions retrieved successfully',
            'data' => $expired,
            'status' => 200
        ], 200);
    }
}