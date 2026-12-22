<?php
namespace App\Enums;
enum ExamType: string {
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Term = 'term';
    case ModelTest = 'model_test';
    case Mega = 'mega';
    case Other = 'other';
    public function label(): string { return match ($this) {
            self::Daily => 'Daily',
            self::Weekly => 'Weekly',
            self::Monthly => 'Monthly',
            self::Term => 'Term',
            self::ModelTest => 'Model Test',
            self::Mega => 'Mega Exam',
            self::Other => 'Other',
    }; }
    public static function options(): array { return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all(); }
}
