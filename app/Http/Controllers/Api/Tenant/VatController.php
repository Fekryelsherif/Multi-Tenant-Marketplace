<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\VatStoreRequest;
use App\Http\Requests\VatUpdateRequest;
use App\Models\Vat;
use App\Services\VatService;
use App\Traits\ResolvesTenantId;
use Illuminate\Http\Request;

class VatController extends Controller
{
    use ResolvesTenantId;
    protected $service;

    public function __construct(VatService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $this->authorize('viewAny', Vat::class);
        $vats=$this->service->list();
        return response()->json(['message' => 'Vats fetched successfully', 'vats' => $vats], 200);
    }

    public function show(Vat $vat)
    {
        $this->authorize('view', $vat);
        return response()->json(['message' => 'Vat fetched successfully', 'vat' => $vat], 200);
    }

    public function store(VatStoreRequest $request)
    {
        $tenantData=$this->resolveTenantIdForStore($request);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }

       $this->authorize('create', Vat::class);

        $data = $request->validated();
        $data['tenant_id'] = $tenantData['tenant_id'];

        $vat=$this->service->create($data);

        return response()->json(['message' => 'Vat created successfully', 'vat' => $vat], 201);
    }

    public function update(VatUpdateRequest $request, Vat $vat)
    {
        $tenantData=$this->resolveTenantIdForTargetUser($request, $vat);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }
        $this->authorize('update', $vat);

        $data = $request->validated();
        $data['tenant_id'] = $tenantData['tenant_id'];

        $vat= $this->service->update($vat->id, $data);

        return response()->json(['message' => 'Vat updated successfully', 'vat' => $vat], 201);
    }

    public function destroy(Vat $vat, Request $request)
    {
        $tenantData=$this->resolveTenantIdForTargetUser($request, $vat);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }
        $this->authorize('delete', $vat);

        $this->service->delete($vat->id);

        return response()->json(['message' => 'Vat deleted successfully'], 200);
    }
}
