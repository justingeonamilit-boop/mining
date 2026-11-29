<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;

class PlatformRoutes
{
    public static function defaultOrganizationSlug(): string
    {
        return (string) config('platform.default_organization_slug', 'julz-gold-ore-mining');
    }

    public static function homeRedirectFor(User $user): RedirectResponse
    {
        if ($user->role === 'super_admin') {
            return redirect()->route('super-admin.dashboard');
        }

        if ($user->role === 'user' && $user->organization_id === 1) {
            return redirect()->route('super-admin.user-dashboard');
        }

        if ($user->role === 'admin') {
            return redirect()->route(
                'organizations.admin',
                $user->organization?->slug ?? self::defaultOrganizationSlug(),
            );
        }

        return redirect()->route(
            'organizations.system',
            $user->organization?->slug ?? self::defaultOrganizationSlug(),
        );
    }

    public static function superAdminRedirectFor(User $user): RedirectResponse
    {
        return match ($user->role) {
            'super_admin' => redirect()->route('super-admin.dashboard'),
            default => redirect()->route('super-admin.user-dashboard'),
        };
    }
}
