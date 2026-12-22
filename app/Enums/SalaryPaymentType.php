<?php
namespace App\Enums;
enum SalaryPaymentType: string {
    case MonthlyFixed = 'monthly_fixed';
    case PerClass = 'per_class';
    case PerStudent = 'per_student';
    case PerBatch = 'per_batch';
    public function label(): string { return match ($this) {
            self::MonthlyFixed => 'মাসিক নির্দিষ্ট',
            self::PerClass => 'প্রতি ক্লাস',
            self::PerStudent => 'প্রতি শিক্ষার্থী',
            self::PerBatch => 'প্রতি ব্যাচ',
    }; }
    public static function options(): array { return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all(); }
}
