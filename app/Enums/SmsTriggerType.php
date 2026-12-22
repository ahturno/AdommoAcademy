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
            self::Absent => 'Absence',
            self::Result => 'Result',
            self::FeeDue => 'Fee Due',
            self::FeeReceipt => 'Fee Receipt',
            self::Welcome => 'Welcome',
            self::Admission => 'Admission',
            self::PaymentReminder => 'Payment Reminder',
            self::Notice => 'Notice',
            self::Manual => 'Manual',
            self::Other => 'Other',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
