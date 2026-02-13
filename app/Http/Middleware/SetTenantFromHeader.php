<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Http\Request;

class SetTenantFromHeader
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user || $user->type !== 'super_admin') {
            return $next($request);
        }

        $tenantId = $request->header('X-Tenant-ID');
        if (!$tenantId) {
            return response()->json(['message' => 'X-Tenant-ID header is required for super_admin'], 400);
        }

        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            return response()->json(['message' => 'Tenant not found'], 404);
        }

        TenantContext::set($tenant);
        return $next($request);
    }
}
