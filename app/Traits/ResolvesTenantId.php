<?php

namespace App\Traits;

use App\Models\Tenant;
use Illuminate\Support\Facades\Log;

trait ResolvesTenantId
{
    protected function resolveTenantIdForStore($request)
    {
        $auth = $request->user();

        if ($auth->type === 'super_admin') {
            $tenantId = $request->header('X-Tenant-ID');
            if (!$tenantId) {
                return ['error' => 'X-Tenant-ID header is required', 'status' => 400];
            }
            $tenant = Tenant::find($tenantId);
            if (!$tenant) {
                return ['error' => 'Tenant not found', 'status' => 404];
            }
            return ['tenant_id' => (int)$tenant->id];
        }

        if ($auth->type === 'tenant_admin') {
            $tenant = Tenant::find($auth->tenant_id);
            if (!$tenant || $tenant->domain !== $request->getHost()) {
                return ['error' => 'Tenant domain mismatch', 'status' => 403];
            }
            return ['tenant_id' => (int)$tenant->id];
        }
        if ($auth->type === 'service_provider') {
            return ['tenant_id' => (int)$auth->tenant_id];
        }

        if ($auth->type === 'customer') {
            return ['tenant_id' => (int)$auth->tenant_id];
        }

        return ['error' => 'Unauthorized', 'status' => 403];
    }

    protected function resolveTenantIdForTargetUser($request, $targetUser)
    {
        $auth = $request->user();

        if ($auth->type === 'super_admin') {
            $tenantId = $request->header('X-Tenant-ID');
            if (!$tenantId) {
                return ['error' => 'X-Tenant-ID header is required', 'status' => 400];
            }
            return ['tenant_id' => (int)$tenantId];
        }

       if ($auth->type === 'tenant_admin') {
    $tenant = Tenant::find($auth->tenant_id);

    if (!$tenant) {
        return ['error' => 'Tenant not found', 'status' => 403];
    }

    $tenantDomain = strtolower($tenant->domain);
    $requestHost = strtolower($request->getHost());

    if (!str_contains($requestHost, $tenantDomain)) {
        return ['error' => 'Tenant domain mismatch', 'status' => 403];
    }
    Log::info('Tenant check', [
    'targetTenant' => $targetUser->tenant_id,
    'authTenant' => $auth->tenant_id
]);


    if (!$targetUser->tenant_id || (int)$targetUser->tenant_id !== (int)$tenant->id) {
    return ['error' => 'Unauthorized user', 'status' => 403];
    }
    return ['tenant_id' => (int)$tenant->id];
}
       if ($auth->type === 'service_provider') {
            return ['tenant_id' => (int)$auth->tenant_id];
        }

        if ($auth->type === 'customer') {
            return ['tenant_id' => (int)$auth->tenant_id];
        }

        return ['error' => 'Unauthorized', 'status' => 403];
    }
}