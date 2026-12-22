<?php

namespace App\Enums;

enum SmsWalletTransactionType: string
{
    case Purchase = 'purchase';
    case Bonus = 'bonus';
    case Usage = 'usage';
    case Refund = 'refund';
    case Adjustment = 'adjustment';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'ক্রয়',
            self::Bonus => 'বোনাস',
            self::Usage => 'ব্যবহার',
            self::Refund => 'ফেরত',
            self::Adjustment => 'সমন্বয়',
            self::Expired => 'মেয়াদোত্তীর্ণ',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
