<?php
namespace App\Enums;
enum ExamStatus: string {
    case Draft = 'draft';
    case Published = 'published';
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case ResultPublished = 'result_published';
    case Cancelled = 'cancelled';
    public function label(): string { return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Ongoing => 'Ongoing',
            self::Completed => 'Completed',
            self::ResultPublished => 'Result Published',
            self::Cancelled => 'Cancelled',
    }; }
    public static function options(): array { return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all(); }
}
