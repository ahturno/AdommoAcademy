<?php

namespace App\Support;

/**
 * বর্তমান request/job কোন institute-এর জন্য চলছে তা ধরে রাখে।
 * Auth/RBAC module এলে login user থেকে এটা set হবে; এখন service/test
 * স্পষ্টভাবে set করে। Context না থাকলে global scope বসে না
 * (Super Admin / console কাজের জন্য) — কিন্তু composite FK database
 * স্তরে সবসময় cross-tenant সম্পর্ক আটকায় (ERD D2)।
 */
class TenantContext
{
    private static ?int $instituteId = null;

    public static function set(?int $instituteId): void
    {
        self::$instituteId = $instituteId;
    }

    public static function id(): ?int
    {
        return self::$instituteId;
    }

    public static function clear(): void
    {
        self::$instituteId = null;
    }

    /**
     * The institute every form/record belongs to automatically.
     * Buyer never picks an Institute in any form (only Branch):
     * explicit tenant context first, then the logged-in user's
     * institute, then the first institute as a safe fallback.
     */
    public static function resolveId(): ?int
    {
        if (self::$instituteId) {
            return self::$instituteId;
        }

        $userInstituteId = null;
        try {
            $userInstituteId = auth()->user()?->institute_id;
        } catch (\Throwable) {
            $userInstituteId = null;
        }
        if ($userInstituteId) {
            return (int) $userInstituteId;
        }

        try {
            $first = \App\Modules\Platform\Models\Institute::withoutGlobalScopes()
                ->orderBy('id')->value('id');

            return $first ? (int) $first : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
