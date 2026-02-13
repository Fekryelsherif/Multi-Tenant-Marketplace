<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Tenant;
use App\Services\TenantContext;

/**
 * IdentifyTenantFromDomain
 *
 * Resolve the tenant from the request host and store it in TenantContext.
 */
class IdentifyTenantFromDomain
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip tenant check for admin auth routes
        if (
            $request->is('api/admin/auth/login') ||
            $request->is('api/admin/auth/logout') ||
            $request->is('api/admin/auth/forgot-password') ||
            $request->is('api/admin/auth/reset-password')
        ) {
            return $next($request);
        }
        // Get host from request, e.g. tenant.domain.com or tenant-example.test
        $host = $request->getHost();

        // Attempt to find tenant by domain
        $tenant = Tenant::where('domain', $host)->first();

        if (! $tenant) {
            // If tenant not found, return 404 with a clear message
            return response()->json([
                'message' => 'Tenant not found for host: ' . $host,
            ], 404);
        }

        if (! $tenant->is_active) {
            return response()->json([
                'message' => 'Tenant is not active.',
            ], 403);
        }

        // Set tenant in the static TenantContext
        TenantContext::set($tenant);

        // Proceed with the request
        return $next($request);
    }
}