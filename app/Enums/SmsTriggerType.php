<?php

namespace App\Enums;

enum SmsTriggerType: string
{
    case Absent = 'absent';
    case Result = 'result';
    case FeeDue = 'fee_due';
    case FeeReceipt = 'fee_receipt';
    case Welcome = 'welcome';
    case Admission = 'admission';
    case PaymentReminder = 'payment_reminder';
    case Notice = 'notice';
    case Manual = 'manual';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Absent => 'অনুপস্থিতি',
            self::Result => 'ফলাফল',
            self::FeeDue => 'ফি বকেয়া',
            self::FeeReceipt => 'ফি রসিদ',
            self::Welcome => 'স্বাগতম',
            self::Admission => 'ভর্তি',
            self::PaymentReminder => 'পেমেন্ট স্মরণ',
            self::Notice => 'নোটিশ',
            self::Manual => 'ম্যানুয়াল',
            self::Other => 'অন্যান্য',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
