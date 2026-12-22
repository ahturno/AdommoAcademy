<?php

namespace App\Enums;

enum FeeInvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Waived = 'waived';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'বকেয়া',
            self::PartiallyPaid => 'আংশিক পরিশোধিত',
            self::Paid => 'পরিশোধিত',
            self::Waived => 'মওকুফ',
            self::Cancelled => 'বাতিল',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
