<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\PlatformRoutes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('vue-app');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $intendedRole = $request->input('intended_role');
        if (! in_array($intendedRole, ['super_admin', 'company', 'admin', 'user'], true)) {
            $referer = (string) $request->headers->get('referer', '');
            if (str_contains($referer, '/super-admin/dashboard')) {
                $intendedRole = 'super_admin';
            } elseif (str_contains($referer, '/company/dashboard')) {
                $intendedRole = 'company';
            } elseif (preg_match('#/organizations/[^/]+/admin#', $referer) === 1 || str_contains($referer, '/admin/dashboard')) {
                $intendedRole = 'admin';
            } elseif (preg_match('#/organizations/[^/]+(?:/|$|\?)#', $referer) === 1 || str_contains($referer, '/user/dashboard')) {
                $intendedRole = 'user';
            }
        }

        if ($intendedRole === 'super_admin') {
            if ($request->user()?->role !== 'super_admin' || $request->user()?->employee_id !== 'SUBADMIN') {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'employee_id' => 'This account is not allowed to use the Super Admin login.',
                ]);
            }

            return redirect()->route('super-admin.dashboard');
        }

        if ($intendedRole === 'company') {
            if ($request->user()?->role !== 'super_admin' || $request->user()?->employee_id === 'SUBADMIN') {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'employee_id' => 'This account is not allowed to use the Company login.',
                ]);
            }

            return redirect()->route('company.dashboard');
        }

        if (in_array($intendedRole, ['super_admin', 'admin', 'user'], true) && $request->user()?->role !== $intendedRole) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'employee_id' => 'This account is not allowed to log in on this page.',
            ]);
        }

        if ($organizationSlug = $request->validated('organization_slug')) {
            if ($request->user()->role === 'admin') {
                $organization = $request->user()->organization;

                return $organization?->is_company
                    ? redirect()->route('companies.dashboard', $organization)
                    : redirect()->route('organizations.admin', $organization?->slug ?? $organizationSlug);
            }

            return redirect()->route('organizations.system', $organizationSlug);
        }

        if ($request->user()->role === 'super_admin') {
            if ($request->user()->employee_id === 'SUBADMIN') {
                return redirect()->route('super-admin.dashboard');
            }

            return redirect()->route('company.dashboard');
        }

        if ($request->user()->role === 'user') {
            if ($request->user()->organization_id === 1) {
                return redirect()->route('super-admin.user-dashboard');
            }
            $user = $request->user()->loadMissing('organization');
            $organizationSlug = $user->organization?->slug ?? PlatformRoutes::defaultOrganizationSlug();

            return redirect()->route('organizations.system', $organizationSlug);
        }

        $user = $request->user()->loadMissing('organization');
        $organizationSlug = $user->organization?->slug ?? PlatformRoutes::defaultOrganizationSlug();

        if ($request->user()->role === 'admin') {
            return $user->organization?->is_company
                ? redirect()->route('companies.dashboard', $user->organization)
                : redirect()->route('organizations.admin', $organizationSlug);
        }

        return redirect()->route('organizations.system', $organizationSlug);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // Redirect to login page after logout
        return redirect()->route('login');
    }
}
