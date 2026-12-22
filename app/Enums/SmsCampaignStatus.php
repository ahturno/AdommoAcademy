<?php

namespace App\Enums;

enum SmsCampaignStatus: string
{
    case Draft = 'draft';
    case Queued = 'queued';
    case Sending = 'sending';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'খসড়া',
            self::Queued => 'অপেক্ষমাণ (queue)',
            self::Sending => 'পাঠানো হচ্ছে',
            self::Completed => 'সম্পন্ন',
            self::Failed => 'ব্যর্থ',
            self::Cancelled => 'বাতিল',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
