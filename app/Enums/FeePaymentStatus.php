<?php

namespace App\Enums;

enum FeePaymentStatus: string
{
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'সম্পন্ন',
            self::Cancelled => 'বাতিল',
            self::Refunded => 'ফেরত দেওয়া',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
