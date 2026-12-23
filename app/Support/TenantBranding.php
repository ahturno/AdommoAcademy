<?php

namespace App\Support;

use App\Modules\Platform\Models\Institute;

/**
 * SaaS buyer branding: panel name/logo/favicon come from the logged-in
 * user's institute (Institute Profile page), falling back to the first
 * institute, then to the ADOMMO Academy defaults. A buyer sets their own
 * name + logo once and the whole panel follows — no code change.
 */
class TenantBranding
{
    public const DEFAULT_NAME = 'ADOMMO Academy';

    public const DEFAULT_LOGO = 'images/adommo-academy-logo.png';

    public static function institute(): ?Institute
    {
        try {
            $id = TenantContext::resolveId();
            if ($id) {
                return Institute::withoutGlobalScopes()->find($id);
            }
        } catch (\Throwable) {
            // Pre-migration / CLI: fall through to defaults.
        }

        return null;
    }

    public static function name(): string
    {
        $name = trim((string) (self::institute()?->name ?? ''));

        return $name !== '' ? $name : self::DEFAULT_NAME;
    }

    /** Public URL of the tenant logo, or the default Academy logo. */
    public static function logoUrl(): string
    {
        $path = self::institute()?->logo_path;
        if ($path) {
            return asset('storage/'.ltrim($path, '/'));
        }

        return asset(self::DEFAULT_LOGO);
    }

    /** Filesystem path for PDF headers (dompdf needs a local file). */
    public static function logoFilePath(?Institute $institute = null): string
    {
        $path = ($institute ?? self::institute())?->logo_path;
        if ($path) {
            $file = storage_path('app/public/'.ltrim($path, '/'));
            if (is_file($file)) {
                return $file;
            }
        }

        return public_path(self::DEFAULT_LOGO);
    }

    public static function primaryColor(): string
    {
        $color = self::institute()?->primary_color;

        return is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? $color : '#0D3F73';
    }
}
