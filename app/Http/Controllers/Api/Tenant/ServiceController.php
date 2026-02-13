<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Services\ServiceService;
use App\Traits\ResolvesTenantId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    protected ServiceService $serviceService;
    use ResolvesTenantId;
    public function __construct(ServiceService $serviceService)
    {
        $this->serviceService = $serviceService;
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

public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Service::class);

        $tenantId = $this->resolveTenantId($request);

        $filters = $request->only(['search', 'min_price', 'max_price']);
        $perPage = (int) $request->get('per_page', 15);

        $services = $this->serviceService->paginateForTenant($tenantId, $filters, $perPage);

        return response()->json([
            'message' => 'Services fetched successfully',
            'services' => $services
        ], 200);
    }

   public function show(Request $request, $id)
{
    $service = $this->serviceService->get((int) $id);
    if (!$service) {
        return response()->json(['message' => 'Not found'], 404);
    }

    $this->authorize('view', $service);

    return response()->json([
        'message' => 'Service fetched successfully',
        'service' => $service
    ], 200);
}

    public function store(Request $request)
{
    $tenantData = $this->resolveTenantIdForStore($request);
    if (isset($tenantData['error'])) {
        return response()->json(['message' => $tenantData['error']], $tenantData['status']);
    }

    $tenantId = $tenantData['tenant_id'];

    $this->authorize('create', Service::class);

    $payload = $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'base_price' => 'required|numeric|min:0',
        'category_id' => 'nullable|exists:categories,id',
        'provider_id' => 'nullable|exists:users,id',

        'images' => 'nullable|array|max:5',
        'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
    ]);

//     {
//     "name":"T-Shirt",
//     "description":"first service",
//     "base_price": 200.00,
//     "category_id":1,
//     "provider_id":2
// }


    $payload['tenant_id'] = $tenantId;
    $user = $request->user();

    if (in_array($user->type, ['super_admin', 'tenant_admin'])) {

        if (!$request->filled('provider_id')) {
            return response()->json(['message' => 'provider_id is required'], 422);
        }

        $provider = User::where('id', $request->provider_id)->first();

        if ($provider->tenant_id !== $tenantId) {
            return response()->json([
                'message' => 'The selected provider does not belong to this tenant.'
            ], 422);
        }

        $payload['provider_id'] = $provider->id;
    }

    if ($user->type === 'service_provider') {
        $payload['provider_id'] = $user->id;

        if ($request->filled('provider_id') && $request->provider_id != $user->id) {
            return response()->json(['message' => "You can't assign service to another provider"], 403);
        }
    }

    if ($request->filled('category_id')) {
        $category = Category::where('id', $request->category_id)->first();

        if (!$category) {
            return response()->json(['message' => 'Invalid category'], 422);
        }

        if ($category->tenant_id !== $tenantId) {
            return response()->json([
                'message' => "This category doesn't belong to this tenant."
            ], 422);
        }

        $payload['category_id'] = $category->id;
    }

    $service = $this->serviceService->create(
        $payload,
        $request->file('images', [])
    );

    return response()->json([
        'message' => 'Service created successfully',
        'Services' => $service
    ], 201);
}




    public function update(Request $request, Service $service)
{
    $tenantData = $this->resolveTenantIdForTargetUser($request, $service);
    if (isset($tenantData['error'])) {
        return response()->json(['message' => $tenantData['error']], $tenantData['status']);
    }

    $tenantId = $tenantData['tenant_id'];
    $this->authorize('update', $service);

    $payload = $request->validate([
        'name' => 'sometimes|string|max:255',
        'description' => 'nullable|string',
        'base_price' => 'sometimes|numeric|min:0',
        'is_active' => 'sometimes|boolean',
        'category_id' => 'nullable|exists:categories,id',
        'images' => 'nullable|array|max:5',
        'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        'replace_images' => 'sometimes|boolean',
        'provider_id' => 'nullable|integer|exists:users,id',
    ]);

    $user = $request->user();
    $payload['tenant_id'] = $tenantId;

    if ($user->type === 'service_provider') {
        $payload['provider_id'] = $user->id;

        if ($request->filled('provider_id') && $request->provider_id != $user->id) {
            return response()->json(['message' => "You can't assign service to another provider"], 403);
        }
    }

    if (in_array($user->type, ['super_admin', 'tenant_admin']) && $request->filled('provider_id')) {
        $provider = User::find($request->provider_id);

        if (!$provider || $provider->tenant_id !== $tenantId) {
            return response()->json(['message' => 'The selected provider does not belong to this tenant.'], 422);
        }

        $payload['provider_id'] = $provider->id;
    }

    if ($request->filled('category_id')) {
        $category = Category::find($request->category_id);

        if (!$category || $category->tenant_id !== $tenantId) {
            return response()->json(['message' => "This category doesn't belong to this tenant."], 422);
        }

        $payload['category_id'] = $category->id;
    }

    $service = $this->serviceService->update(
        $service,
        $payload,
        $request->file('images', []),
        $request->boolean('replace_images')
    );

    return response()->json([
        'message' => 'Service updated successfully',
        'service' => $service
    ], 200);
}


    public function destroy(Service $service, Request $request)
    {
        $tenantData = $this->resolveTenantIdForTargetUser($request, $service);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }

        $this->authorize('delete', $service);

        $payload = $request->validate([

        ]);

        $payload['tenant_id'] = $tenantData['tenant_id'];


        $this->serviceService->delete($service);
        return response()->json([
            'message' => 'Services Deleted successfully',

        ], 200);

    }
}
