<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Http\Request;

class TenantAutoResolver
{
    protected array $exemptRoutes = [
        'auth.register.customer',
        'auth.register.provider',
        'auth.login',
        'auth.logout',
        'auth.forgot-password',
        'password.reset',
        'admin.tenant.store',
        'admin.tenant.index',
        'admin.tenant.show',
        'admin.tenant.update',
        'admin.tenant.destroy',
        'admin.tenant.tenant',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $routeName = $request->route()?->getName();

        if ($user && $user->type === 'super_admin') {
            if (!in_array($routeName, $this->exemptRoutes)) {
                $tenantId = $request->header('X-Tenant-ID');
                if (!$tenantId) {
                    return response()->json(['message' => 'X-Tenant-ID header is required for super_admin'], 400);
                }
                $tenant = Tenant::find($tenantId);
                if (!$tenant) {
                    return response()->json(['message' => 'Tenant not found'], 404);
                }
                TenantContext::set($tenant);
            }
            return $next($request);
        }

        if ($user && $user->type === 'tenant_admin') {
            $domain = $request->getHost();
            $tenantFromDomain = Tenant::where('domain', $domain)->first();
            if (!$tenantFromDomain) {
                return response()->json(['message' => 'Tenant domain not recognized'], 403);
            }
            if ($user->tenant_id !== $tenantFromDomain->id) {
                return response()->json(['message' => 'Unauthorized: tenant domain does not match tenant_admin'], 403);
            }
            TenantContext::set($tenantFromDomain);
            return $next($request);
        }

        return $next($request);
    }
}
