<?php

namespace App\Http\Controllers\Api\Tenant;
use App\Events\TestEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\CommissionRateStoreRequest;
use App\Http\Requests\CommissionRateUpdateRequest;
use App\Models\CommissionRate;
use App\Services\CommissionRateService;
use App\Traits\ResolvesTenantId;
use App\Traits\TenantDomainConfirmationTrait;
use Illuminate\Http\Request;

class CommissionRateController extends Controller
{
    use ResolvesTenantId, TenantDomainConfirmationTrait;
    protected CommissionRateService $service;

    public function __construct(CommissionRateService $service)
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

    public function index(Request $request)
    {
        $this->authorize('viewAny', CommissionRate::class);

        $filters = $request->only(['tenant_id']);
        $perPage = (int) $request->get('per_page', 15);
        $rates = $this->service->index($filters, $perPage);
        return response()->json([
            'message' => 'Commission Rates fetched successfully',
            'rates' =>$rates,
        ],200);
    }

    public function store(CommissionRateStoreRequest $request)
    {
        $tenantData = $this->resolveTenantIdForStore($request);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }
        $this->authorize('create', CommissionRate::class);

        $data = $request->validated();
        $data['tenant_id'] = $tenantData['tenant_id'];
        $rate = $this->service->store($data);

        return response()->json(['message' => 'Commission Rate created successfully','rate' => $rate], 201);
    }

    public function show(CommissionRate $commissionRate)
    {
        $this->authorize('view', $commissionRate);

        return response()->json(['message' => 'Commission Rate fetched successfully','rate' => $commissionRate],200);
    }

    public function update(CommissionRateUpdateRequest $request, CommissionRate $commissionRate)
    {
        $tenantData = $this->resolveTenantIdForTargetUser($request, $commissionRate);

        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }
        $this->authorize('update', $commissionRate);

        $data=$request->validated();
        $data['tenant_id'] = $tenantData['tenant_id'];

        $updated = $this->service->update($commissionRate,$data);

        return response()->json(['message' => 'Commission Rate updated successfully','rate' => $updated],201);
    }

    public function destroy(Request $request,CommissionRate $commissionRate)
    {
        $tenantData = $this->resolveTenantIdForTargetUser($request, $commissionRate);
        $this->authorize('delete', $commissionRate);

        $request->merge(['tenant_id' => $tenantData['tenant_id']]);
        $this->service->delete($commissionRate);

        return response()->json(['message' => 'Commission Rate Deleted successfully'],200);
    }
}
