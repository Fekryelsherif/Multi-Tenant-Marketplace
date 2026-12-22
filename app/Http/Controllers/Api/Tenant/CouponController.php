<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Service;
use App\Services\CouponService;
use App\Traits\TenantDomainConfirmationTrait;
use Illuminate\Http\Request;
use App\Traits\ResolvesTenantId;
use Symfony\Component\HttpFoundation\JsonResponse;

class CouponController extends Controller
{
    use TenantDomainConfirmationTrait,ResolvesTenantId;

    protected CouponService $service;

    public function __construct(CouponService $service)
    {
        $this->service = $service;

    }

    protected function resolveTenantId(Request $request) :int
{
    $user = $request->user();

    $tenantId = $user->type === 'super_admin'
        ? (int) $request->header('X-Tenant-ID')
        : $user->tenant_id;

    if (! $tenantId) {
       abort(400, 'Tenant ID missing');
    }

    return $tenantId;
}

    public function index(Request $request):JsonResponse
    {
        $user = $request->user();
        $perPage = (int) $request->get('per_page', 15);

        $tenantId = $this->resolveTenantId($request);
        $filters = [
            'tenant_id' => $tenantId,
            'service_id' => $request->get('service_id'),
            'search' => $request->get('search')
        ];
        $tenantId=$this->tenantDomainConfirmation($request);

        $result = $this->service->paginate($filters, $perPage);

        return response()->json(['message' => 'Coupons fetched', 'data' => $result], 200);
    }

    public function store(Request $request)
    {
        $tenantData = $this->resolveTenantIdForStore($request);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }

        $tenantId = $tenantData['tenant_id'];
        $this->authorize('create', Coupon::class);

        // $tenantId = $this->resolveTenantId($request);
        // if (! $tenantId) {
        //     return response()->json(['message' => 'Tenant ID missing'], 400);
        // }

        $payload = $request->validate([
           'service_id' => 'required|integer|exists:services,id',
            'code' => 'required|string|unique:coupons,code',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date',
            'is_active' => 'boolean',
        ]);

        $user = $request->user();

        $payload['tenant_id'] = $tenantId;
        if ($user->type === 'service_provider') {

            if (!$request->filled('service_id')) {
                return response()->json(['message' => 'service_id is required'], 422);
            }

            $service = Service::find($request->service_id);

            if (!$service || $service->provider_id !== $user->id) {
                return response()->json(['message' => 'You do not own this service'], 403);
            }
        }

        $coupon = $this->service->create($payload);

        return response()->json(['message' => 'Coupon created', 'data' => $coupon], 201);
    }

    public function show(int $id, Request $request)
    {
        // $tenantId = $this->resolveTenantId($request);
        // $tenantId=$this->tenantDomainConfirmation($request);

        $coupon = $this->service->find($id);

        if (! $coupon ) {
            return response()->json(['message' => 'Coupon not found'], 404);
        }

        $this->authorize('view', $coupon);


        return response()->json(['message' => 'Coupon fetched', 'data' => $coupon], 200);
    }

    public function update(Request $request, Coupon $coupon)
    {
        $tenantData = $this->resolveTenantIdForTargetUser($request, $coupon);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }

        $tenantId = $tenantData['tenant_id'];

        $this->authorize('update', $coupon);

        $payload = $request->validate([
            'service_id' => 'sometimes|nullable|integer|exists:services,id',
            'code' => 'sometimes|string|unique:coupons,code,' . $coupon->id,
            'type' => 'sometimes|in:percentage,fixed',
            'value' => 'sometimes|numeric|min:0',
            'usage_limit' => 'sometimes|nullable|integer|min:1',
            'starts_at' => 'sometimes|nullable|date',
            'expires_at' => 'sometimes|nullable|date',
            'is_active' => 'sometimes|boolean',
        ]);

        if (!empty($payload['service_id'])) { $svc=Service::find($payload['service_id']); if (!$svc || $svc->tenant_id !== $tenantId || (auth()->user()->type==='service_provider' && $svc->provider_id !== auth()->id())) return response()->json(['message'=>'Service not found'],403); }
        $payload['tenant_id'] = $tenantId;

        $updated = $this->service->update($coupon, $payload);

        return response()->json(['message' => 'Coupon updated', 'data' => $updated], 200);
    }

    public function destroy(Coupon $coupon)
    {
        $this->authorize('delete', $coupon);

        $this->service->delete($coupon);

        return response()->json(['message' => 'Coupon deleted', 'data' => null], 200);
    }

    public function usage(int $id)
    {
        $coupon = $this->service->find($id); if (!$coupon) return response()->json(['message'=>'Coupon not found'],404); $this->authorize('view', $coupon);
        $count = $this->service->indexUsageByCoupon($id);
        return response()->json(['message' => 'Usage count', 'data' => ['count' => $count]], 200);
    }
}