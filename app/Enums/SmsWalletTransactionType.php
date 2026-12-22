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
            self::Purchase => 'Purchase',
            self::Bonus => 'Bonus',
            self::Usage => 'Usage',
            self::Refund => 'Refund',
            self::Adjustment => 'Adjustment',
            self::Expired => 'Expired',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
