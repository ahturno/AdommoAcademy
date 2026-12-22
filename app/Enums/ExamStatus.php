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
            self::Draft => 'খসড়া',
            self::Published => 'প্রকাশিত',
            self::Ongoing => 'চলমান',
            self::Completed => 'সম্পন্ন',
            self::ResultPublished => 'ফল প্রকাশিত',
            self::Cancelled => 'বাতিল',
    }; }
    public static function options(): array { return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all(); }
}
