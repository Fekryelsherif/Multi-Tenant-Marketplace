<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\TenantSubscription;
use App\Services\SuperAdminTenantService;
use App\Services\TenantSubscriptionService;
use Illuminate\Http\Request;

class SuperAdminTenantController extends Controller
{
    protected SuperAdminTenantService $service;

    public function __construct(SuperAdminTenantService $service)
    {
        $this->service = $service;
      //  $this->authorizeResource(TenantSubscription::class, 'subscription');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', TenantSubscription::class);
        $perPage = $request->query('per_page', 15);
        $subscriptions = $this->service->index($perPage);
        return response()->json([
            'message' => 'Tenant subscriptions retrieved successfully',
            'data' => $subscriptions,
            'status' => 200
        ], 200);
    }

    public function show(TenantSubscription $subscription)
    {
        $this->authorize('view', $subscription);
        return response()->json([
            'message' => 'Tenant subscription retrieved successfully',
            'data' => $subscription,
            'status' => 200
        ], 200);
    }

    public function updateStatus(Request $request, TenantSubscription $subscription)
    {
        $this->authorize('update', $subscription);
        $request->validate(['status' => 'required|in:active,cancelled,expired,pending']);
        $updated = $this->service->updateStatus($subscription, $request->status);
        return response()->json([
            'message' => 'Tenant subscription status updated successfully',
            'data' => $updated,
            'status' => 200
        ], 200);
    }

    public function updatePaymentStatus(Request $request, TenantSubscription $subscription)
    {
        $this->authorize('update', $subscription);
        $request->validate(['payment_status' => 'required|in:paid,unpaid,pending']);
        $updated = $this->service->updatePaymentStatus($subscription, $request->payment_status);
        return response()->json([
            'message' => 'Tenant subscription payment status updated successfully',
            'data' => $updated,
            'status' => 200
        ], 200);
    }

    public function destroy(TenantSubscription $subscription)
    {
        $this->authorize('delete', $subscription);
        $this->service->destroy($subscription);
        return response()->json([
            'message' => 'Tenant subscription deleted successfully',
            'data' => null,
            'status' => 200
        ], 200);
    }
}