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
}
