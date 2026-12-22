<?php

namespace App\Enums;

enum AdmissionType: string
{
    case Regular = 'regular';
    case Scholarship = 'scholarship';
    case Waiver = 'waiver';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular',
            self::Scholarship => 'Scholarship',
            self::Waiver => 'Waiver',
            self::Other => 'Other',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
