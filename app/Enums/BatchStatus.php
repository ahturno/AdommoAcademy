<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'সক্রিয়',
            self::Inactive => 'নিষ্ক্রিয়',
            self::Completed => 'সম্পন্ন',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
