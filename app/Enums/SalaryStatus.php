<?php
namespace App\Enums;
enum SalaryStatus: string {
    case Draft = 'draft';
    case Approved = 'approved';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    public function label(): string { return match ($this) {
            self::Draft => 'খসড়া',
            self::Approved => 'অনুমোদিত',
            self::PartiallyPaid => 'আংশিক পরিশোধিত',
            self::Paid => 'পরিশোধিত',
    }; }
    public static function options(): array { return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all(); }
}
