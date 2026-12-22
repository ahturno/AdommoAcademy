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
            self::Daily => 'দৈনিক',
            self::Weekly => 'সাপ্তাহিক',
            self::Monthly => 'মাসিক',
            self::Term => 'টার্ম',
            self::ModelTest => 'মডেল টেস্ট',
            self::Mega => 'মেগা পরীক্ষা',
            self::Other => 'অন্যান্য',
    }; }
    public static function options(): array { return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all(); }
}
