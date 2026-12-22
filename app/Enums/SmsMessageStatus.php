<?php

namespace App\Enums;

enum SmsMessageStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Undelivered = 'undelivered';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'অপেক্ষমাণ (queue)',
            self::Sent => 'পাঠানো হয়েছে',
            self::Delivered => 'পৌঁছেছে',
            self::Failed => 'ব্যর্থ',
            self::Undelivered => 'পৌঁছায়নি',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
