<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle($request, Closure $next, $permission)
    {
        if (!Gate::allows($permission)) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        return $next($request);
    }
}
