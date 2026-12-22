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
            self::Waitlisted => 'Waitlisted',
            self::Active => 'Active',
            self::Transferred => 'Transferred',
            self::Deactivated => 'Deactivated',
            self::Completed => 'Completed',
            self::Left => 'Left',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
