<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscriptionPlanStoreRequest;
use App\Http\Requests\SubscriptionPlanUpdateRequest;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionPlanService;
use Illuminate\Http\Request;


class SubscriptionPlanController extends Controller
{
    protected SubscriptionPlanService $service;

    public function __construct(SubscriptionPlanService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', SubscriptionPlan::class);

        $filters = $request->only(['search']);
        $perPage = (int) $request->get('per_page', 15);

        return response()->json([
            'message' => 'Subscription Plans fetched successfully',
            'plans' => $this->service->index($filters, $perPage)
        ], 200);
    }

    public function store(SubscriptionPlanStoreRequest $request)
    {
        $this->authorize('create', SubscriptionPlan::class);

        $subscription = $this->service->store($request->validated());

        return response()->json(['message' => ' Subscription Plan created successfully', ' $subscription' =>  $subscription], 201);
    }

    public function show(SubscriptionPlan $subscriptionPlan)
    {
        $this->authorize('view', $subscriptionPlan);

        return response()->json(['message' => 'Subscription Plan fetched successfully', 'subscription' => $subscriptionPlan], 200);
    }

    public function update(SubscriptionPlanUpdateRequest $request, SubscriptionPlan $subscriptionPlan)
    {
        $this->authorize('update', $subscriptionPlan);

        $updated = $this->service->update($subscriptionPlan, $request->validated());

        return response()->json(['message' => 'Subscription Plan updated successfully', 'subscription' => $updated], 201);
    }

    public function destroy(SubscriptionPlan $subscriptionPlan)
    {
        $this->authorize('delete', $subscriptionPlan);

        $this->service->delete($subscriptionPlan);

        return response()->json(['message' => 'Subscription Plan Deleted successfully'], 200);
    }
}
