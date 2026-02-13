<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle($request, Closure $next)
{
    $tenantId = $request->header('X-Tenant-ID');

    if (!$tenantId) {
        return response()->json(['message' => 'Tenant missing'], 400);
    }

    $tenant = Tenant::find($tenantId);

    if (!$tenant) {
        return response()->json(['message' => 'Invalid tenant'], 404);
    }

    app()->instance('tenant', $tenant);

    return $next($request);
}

}
