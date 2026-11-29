<?php

namespace App\Support;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;

class TenantAccess
{
    public const SUPER_ADMIN_ACTIVE_ORGANIZATION_KEY = 'super_admin_active_organization_id';

    public static function organizationIdFor(Request $request): ?int
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        if ($user->role === 'super_admin') {
            $organizationId = $request->session()->get(self::SUPER_ADMIN_ACTIVE_ORGANIZATION_KEY);

            return $organizationId ? (int) $organizationId : null;
        }

        return $user->organization_id ? (int) $user->organization_id : null;
    }

    public static function activeOrganizationFor(Request $request): ?Organization
    {
        $organizationId = self::organizationIdFor($request);

        if (! $organizationId) {
            return null;
        }

        return Organization::query()->find($organizationId);
    }

    public static function superAdminIsManagingCompany(Request $request): bool
    {
        return $request->user()?->role === 'super_admin'
            && (bool) $request->session()->get(self::SUPER_ADMIN_ACTIVE_ORGANIZATION_KEY);
    }
}
