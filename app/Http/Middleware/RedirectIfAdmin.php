<?php

namespace App\Http\Middleware;

use App\Support\PlatformRoutes;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class RedirectIfAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response|RedirectResponse)  $next
     * @return Response|RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && Auth::user()->role === 'admin') {
            $organizationSlug = Auth::user()->organization?->slug ?? PlatformRoutes::defaultOrganizationSlug();

            return redirect()->route('organizations.admin', $organizationSlug);
        }

        return $next($request);
    }
}
