<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Deactivated = 'deactivated';
    case Alumni = 'alumni';
    case Graduated = 'graduated';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'সক্রিয়',
            self::Inactive => 'নিষ্ক্রিয়',
            self::Deactivated => 'ডিঅ্যাক্টিভেটেড',
            self::Alumni => 'প্রাক্তন',
            self::Graduated => 'উত্তীর্ণ',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
