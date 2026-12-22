<?php

namespace App\Enums;

enum BloodGroup: string
{
    case APositive = 'a_positive';
    case ANegative = 'a_negative';
    case BPositive = 'b_positive';
    case BNegative = 'b_negative';
    case ABPositive = 'ab_positive';
    case ABNegative = 'ab_negative';
    case OPositive = 'o_positive';
    case ONegative = 'o_negative';

    public function label(): string
    {
        return match ($this) {
            self::APositive => 'A+', self::ANegative => 'A-',
            self::BPositive => 'B+', self::BNegative => 'B-',
            self::ABPositive => 'AB+', self::ABNegative => 'AB-',
            self::OPositive => 'O+', self::ONegative => 'O-',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
