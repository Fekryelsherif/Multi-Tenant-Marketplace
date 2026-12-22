<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Traits\ResolvesTenantId;

class AdminUserController extends Controller
{
    use ResolvesTenantId;

    protected UserService $service;

    public function __construct(UserService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);
        $filters = $request->only(['type', 'search']);
        $perPage = (int) $request->get('per_page', 15);
        $users = $this->service->list($filters, $perPage);
        return response()->json(['message' => 'Users fetched successfully', 'users' => $users], 200);
    }

    public function show($id)
    {
        $user = $this->service->get((int)$id);
        if ($user) $this->authorize('view', $user);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }
        return response()->json(['message' => 'User fetched successfully', 'user' => $user], 200);
    }

    public function store(Request $request)
    {
        $tenantData = $this->resolveTenantIdForStore($request);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }

        $this->authorize('create', User::class);

        $payload = $request->validate([
            'fname' => 'required|string',
            'lname' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'type' => 'required|in:service_provider,customer,tenant_admin,super_admin',
            'phone' => 'nullable|string'
        ]);

        if ($request->user()->type !== 'super_admin' && !in_array($payload['type'], ['service_provider','customer'], true)) return response()->json(['message'=>'Forbidden role assignment'],403);
        $payload['tenant_id'] = $tenantData['tenant_id'];

        $newUser = $this->service->create($payload);

        return response()->json(['message' => 'User created successfully', 'user' => $newUser], 201);
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $tenantData = $this->resolveTenantIdForTargetUser($request, $user);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }
        $payload = $request->validate([
            'fname' => 'sometimes|string|max:255',
            'lname' => 'sometimes|string|max:255',
            'email' => ['sometimes','email',Rule::unique('users','email')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'type' => 'sometimes|in:service_provider,customer,tenant_admin,super_admin',
            'phone' => 'sometimes|nullable|string|max:20'
        ]);

        if ($request->user()->type !== 'super_admin' && isset($payload['type']) && !in_array($payload['type'], ['service_provider','customer'], true)) return response()->json(['message'=>'Forbidden role assignment'],403);
        if (empty($payload['password'])) {
            unset($payload['password']);
        }

        $payload['tenant_id'] = $tenantData['tenant_id'];

        $updated = $this->service->update($user, $payload);

        return response()->json(['message' => 'User updated successfully', 'user' => $updated], 200);
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorize('delete', $user);

        $tenantData = $this->resolveTenantIdForTargetUser($request, $user);
        if (isset($tenantData['error'])) {
            return response()->json(['message' => $tenantData['error']], $tenantData['status']);
        }

        $this->service->delete($user);

        return response()->json(['message' => 'User deleted successfully'], 200);
    }

    public function providers(Request $request)
    {
        $this->authorize('viewAny', User::class);
        $users=$this->service->providers();
        if(!$users){
            return response()->json(['message' => 'providers not found'], 404);
        }
        return response()->json(['message' => 'providers fetched successfully', 'providers' => $users], 200);
    }

    public function customers(Request $request)
    {
        $this->authorize('viewAny', User::class);
        $users=$this->service->customers();
        if(!$users){
            return response()->json(['message' => 'customers not found'], 404);
        }
        return response()->json(['message' => 'customers fetched successfully', 'customers' => $users], 200);
    }

}
