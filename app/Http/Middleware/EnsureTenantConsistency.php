<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;

class EnsureTenantConsistency
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $tenant = TenantContext::get();

        if (!$user) return $next($request);
        if ($user->type === 'super_admin') return $next($request);

        if (!$tenant || $user->tenant_id !== $tenant->id) {
            return response()->json(['message' => 'Unauthorized tenant access'], 403);
        }

        return $next($request);
    }
}
