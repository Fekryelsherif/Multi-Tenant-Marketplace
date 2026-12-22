<?php
namespace App\Traits;
use App\Models\Tenant;
trait ResolvesTenantId
{
    protected function resolveTenantIdForStore($request)
    {
        $auth = $request->user();
        if (!$auth) return ['error'=>'Unauthorized','status'=>401];
        if ($auth->type === 'super_admin') {
            $tenantId = $request->header('X-Tenant-ID');
            if (!$tenantId) return ['error'=>'X-Tenant-ID header is required','status'=>400];
            $tenant = Tenant::find($tenantId);
            if (!$tenant) return ['error'=>'Tenant not found','status'=>404];
            return ['tenant_id'=>(int)$tenant->id];
        }
        if (!$auth->tenant_id) return ['error'=>'User is not assigned to a tenant','status'=>403];
        return ['tenant_id'=>(int)$auth->tenant_id];
    }
    protected function resolveTenantIdForTargetUser($request, $target)
    {
        $auth = $request->user();
        if (!$auth) return ['error'=>'Unauthorized','status'=>401];
        $targetTenantId = $target->tenant_id ?? null;
        if ($auth->type === 'super_admin') {
            $headerTenantId = $request->header('X-Tenant-ID');
            if ($headerTenantId && $targetTenantId && (int)$headerTenantId !== (int)$targetTenantId) return ['error'=>'Tenant mismatch','status'=>403];
            return ['tenant_id'=>$targetTenantId ? (int)$targetTenantId : ($headerTenantId ? (int)$headerTenantId : null)];
        }
        if (!$auth->tenant_id || !$targetTenantId || (int)$auth->tenant_id !== (int)$targetTenantId) return ['error'=>'Unauthorized tenant access','status'=>403];
        return ['tenant_id'=>(int)$auth->tenant_id];
    }
}
