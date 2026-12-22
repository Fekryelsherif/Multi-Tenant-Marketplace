<?php
namespace App\Http\Middleware;
use App\Models\Tenant;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class TenantAutoResolver
{
    public function handle(Request $request, Closure $next)
    {
        TenantContext::clear();
        $user = $request->user() ?: Auth::guard('sanctum')->user();
        if (!$user) return $next($request);
        if ($user->type === 'super_admin') {
            $tenant = null;
            if ($request->header('X-Tenant-ID')) {
                $tenant = Tenant::find($request->header('X-Tenant-ID'));
                if (!$tenant) return response()->json(['message' => 'Tenant not found'], 404);
            }
            TenantContext::set($tenant, true);
            return $next($request);
        }
        if (!$user->tenant_id) {
            if ($request->is('api/profile','api/notifications','api/notifications/*','api/auth/logout')) return $next($request);
            return response()->json(['message' => 'User is not assigned to a tenant'], 403);
        }
        $tenant = Tenant::find($user->tenant_id);
        if (!$tenant || !$tenant->is_active) return response()->json(['message' => 'Tenant not found or inactive'], 403);
        TenantContext::set($tenant);
        return $next($request);
    }
}
