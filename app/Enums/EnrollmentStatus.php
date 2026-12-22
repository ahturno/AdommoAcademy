<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Waitlisted = 'waitlisted';
    case Active = 'active';
    case Transferred = 'transferred';
    case Deactivated = 'deactivated';
    case Completed = 'completed';
    case Left = 'left';

    public function label(): string
    {
        return match ($this) {
            self::Waitlisted => 'অপেক্ষমাণ (ওয়েটলিস্ট)',
            self::Active => 'সক্রিয়',
            self::Transferred => 'স্থানান্তরিত',
            self::Deactivated => 'ডিঅ্যাক্টিভেটেড',
            self::Completed => 'সম্পন্ন',
            self::Left => 'ছেড়ে গেছে',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
