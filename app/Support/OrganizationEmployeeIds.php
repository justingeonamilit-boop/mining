<?php

namespace App\Support;

use Illuminate\Support\Str;

class OrganizationEmployeeIds
{
    public static function prefixForSlug(?string $slug): string
    {
        if ($slug === null || $slug === '' || $slug === PlatformRoutes::defaultOrganizationSlug()) {
            return '';
        }

        $primarySegment = Str::upper(Str::substr(explode('-', $slug, 2)[0], 0, 6));

        return $primarySegment === '' ? '' : $primarySegment.'-';
    }

    public static function administratorIdForSlug(?string $slug): string
    {
        return self::prefixForSlug($slug).'ADMIN';
    }

    public static function administratorPasswordForSlug(?string $slug): string
    {
        return self::administratorIdForSlug($slug).'123';
    }
}
