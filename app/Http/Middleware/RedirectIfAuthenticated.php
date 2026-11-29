<?php

namespace App\Http\Middleware;

use App\Support\PlatformRoutes;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next, ?string ...$guards): Response
    {
        if (Auth::check()) {
            return PlatformRoutes::homeRedirectFor(Auth::user());
        }

        return $next($request);
    }
}
