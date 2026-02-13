<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CategoryService;
use App\Traits\ResolvesTenantId;
use App\Traits\TenantDomainConfirmationTrait;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    use ResolvesTenantId , TenantDomainConfirmationTrait;
    protected CategoryService $service;

    public function __construct(CategoryService $service)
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
    $tenantId = $this->resolveTenantId($request);
    if (isset($tenantId['error'])) {
        return response()->json([
            'message' => $tenantId['error']
        ], $tenantId['status']);
    }

    $domainCheck = $this->tenantDomainConfirmation($request);
    if (isset($domainCheck['error'])) {
        return response()->json([
            'message' => $domainCheck['error']
        ], $domainCheck['status']);
    }


    $this->authorize('viewAny', Category::class);

    $filters = $request->only(['search']);
    $perPage = (int) $request->get('per_page', 15);

    $categories = $this->service->list(
        $tenantId,
        $filters,
        $perPage
    );

    return response()->json([
        'message' => 'Categories fetched successfully',
        'categories' => $categories,
    ], 200);
}


    public function show($id)
    {
        $this->authorize('view', Category::class);
        $category = $this->service->get((int) $id);
        if (! $category) {
            return response()->json(['message' => 'Category Not found'], 404);
        }
        return response()->json([ 'message' => 'Category fetched successfully','category' => $category], 200);
    }

    public function store(Request $request)
    {
        $tenantData= $this->resolveTenantIdForStore($request);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }
         $this->authorize('create', Category::class);
         $tenantId = $tenantData['tenant_id'];
        $payload = $request->validate([
           'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories')->where(function ($query) use ($tenantId) {
                    return $query->where('tenant_id', $tenantId);
                })
            ],
            'description' => 'nullable|string',
        ]);

        $payload['tenant_id'] = $tenantId;
        $category = $this->service->create($payload);

        return response()->json([
            'message' => 'Category created successfully',
            'Category' => $category
        ], 201);
    }

    public function update(Request $request, Category $category)
    {
        $tenantData = $this->resolveTenantIdForTargetUser($request, $category);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }
        $tenantId = $tenantData['tenant_id'];
        $categoryId = $category->id;

        $payload = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('categories')
                    ->ignore($categoryId)
                    ->where(function ($query) use ($tenantId) {
                        return $query->where('tenant_id', $tenantId);
                    }),
            ],



            'description' => 'nullable|string',
        ]);
        $this->authorize('update', $category);
        $payload['tenant_id'] = $tenantId;

        $category = $this->service->update($category, $payload);

        return response()->json([
            'message' => 'Category updated successfully', 'Category' => $category
        ], 201);
    }

    public function destroy(Category $category)
    {
        $this->authorize('delete', $category); // implement CategoryPolicy if needed
        $this->service->delete($category);
        return response()->json(['message' => 'Category deleted successfully'], 200);
    }
}
