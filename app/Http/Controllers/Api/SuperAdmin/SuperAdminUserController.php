<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SuperAdminUserService;
use App\Services\TenantContext;
use App\Traits\ResolvesTenantId;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SuperAdminUserController extends Controller
{
    use ResolvesTenantId;
    protected SuperAdminUserService $service;
    protected function ensureSuperAdmin(): void { if (auth()->user()?->type !== 'super_admin') abort(403); }

    public function __construct(SuperAdminUserService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $this->ensureSuperAdmin();
        $this->authorize('viewAny', User::class);
        $filters = [
            'type' => 'tenant_admin',
            'search' => $request->get('search')
        ];

        $perPage = (int) $request->get('per_page', 15);
        $users = $this->service->list($filters, $perPage);

        return response()->json([
            'message' => 'Users fetched successfully',
            'users' => $users
        ], 200);
    }

    public function show(User $user)
    {
        $this->ensureSuperAdmin();
        $this->authorize('view', $user);

        $user=$this->service->get($user->id);

        if (!$user) {
            return response()->json(['message' => 'Tenant not found'], 404);
        }
        return response()->json([
            'message' => 'User fetched successfully',
            'user' => $user
        ], 200);
    }

    public function store(Request $request)
    {
        $this->ensureSuperAdmin();
        $authUser = $request->user();
        if (!$authUser) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

       $tenantResult=$this->resolveTenantIdForStore($request);
       if (isset($tenantResult['error'])) {
           return response()->json(['message' => $tenantResult['error']], $tenantResult['status']);
       }

        $payload = $request->validate([
            'fname' => 'required|string',
            'lname' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'phone' => 'nullable|string'
        ]);

        $payload['tenant_id'] = $tenantResult['tenant_id'];
        $payload['type'] = 'tenant_admin';

        $newUser = $this->service->create($payload);

        return response()->json([
            'message' => 'User created successfully',
            'user' => $newUser
        ], 201);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureSuperAdmin();
       $this->authorize('update', $user);
       $tenantResult=$this->resolveTenantIdForTargetUser($request,$user);

       if (isset($tenantResult['error'])) {
           return response()->json(['message' => $tenantResult['error']], $tenantResult['status']);
       }
        $payload = $request->validate([
            'fname' => 'sometimes|string|max:255',
            'lname' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string',
            'email' => [
                'sometimes',
                'email',
                Rule::unique('users')->ignore($user->id)
            ],
            'password' => 'nullable|string|min:8|confirmed',
            'tenant_id' => 'sometimes|nullable|exists:tenants,id'
        ]);

        $payload['type'] = 'tenant_admin';

        if (empty($payload)) {
            return response()->json(['message' => 'No data to update'], 422);
        }

        $updated = $this->service->update($user, $payload);

        return response()->json([
            'message' => 'User updated successfully',
            'user' => $updated
        ], 200);
    }

    public function destroy(Request $request,User $user)
    {
        $this->ensureSuperAdmin();
       $this->authorize('delete', $user);

       $tenantResult=$this->resolveTenantIdForTargetUser($request,$user);
       if (isset($tenantResult['error'])) {
           return response()->json(['message' => $tenantResult['error']], $tenantResult['status']);
       }
        $deleted = $this->service->delete($user);

        return response()->json([
            'message' => $deleted ? 'User deleted successfully' : 'Failed to delete user'
        ], $deleted ? 200 : 500);
    }

    public function existsTenantAdmin(Request $request)
    {
        $this->ensureSuperAdmin();
        $tenantId = $request->get('tenant_id') ?? null;
        $exists = $this->service->existsTenantAdmin($tenantId);

        return response()->json([
            'exists' => $exists
        ], 200);
    }
}
