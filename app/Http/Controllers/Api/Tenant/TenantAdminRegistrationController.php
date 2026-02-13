<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTenantAdminRequest;
use App\Services\TenantAdminRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class TenantAdminRegistrationController extends Controller
{
    public function __construct(protected TenantAdminRegistrationService $service) {}

    public function register(StoreTenantAdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $this->service->registerTenantAdmin($data);

        return response()->json([
            'message' => 'TenantAdmin registered successfully',
            'TenantAdmin' => $user
        ], 201);
    }
}
