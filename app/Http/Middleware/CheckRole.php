<?php

namespace App\Http\Middleware;

use App\Support\TenantAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if ($role === 'admin' && TenantAccess::superAdminIsManagingCompany($request)) {
            return $next($request);
        }

        if (! $request->user() || $request->user()->role !== $role) {
            if (! auth()->check()) {
                return redirect()->route('login');
            }

            abort(403);
        }

        return $next($request);
    }
}
