<?php

namespace App\Enums;

enum SmsWalletTransactionStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'অনুমোদনের অপেক্ষায়',
            self::Completed => 'সম্পন্ন',
            self::Failed => 'ব্যর্থ/প্রত্যাখ্যাত',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
