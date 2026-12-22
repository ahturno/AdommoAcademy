<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Rocket = 'rocket';
    case Bank = 'bank';
    case Online = 'online';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'নগদ',
            self::Bkash => 'বিকাশ',
            self::Nagad => 'নগদ (Nagad)',
            self::Rocket => 'রকেট',
            self::Bank => 'ব্যাংক',
            self::Online => 'অনলাইন',
            self::Other => 'অন্যান্য',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
