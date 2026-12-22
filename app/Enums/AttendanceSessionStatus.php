<?php

namespace App\Enums;

enum AttendanceSessionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'খসড়া',
            self::Submitted => 'জমা দেওয়া',
            self::Approved => 'অনুমোদিত',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
