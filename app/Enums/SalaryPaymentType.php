<?php
namespace App\Enums;
enum SalaryPaymentType: string {
    case MonthlyFixed = 'monthly_fixed';
    case PerClass = 'per_class';
    case PerStudent = 'per_student';
    case PerBatch = 'per_batch';
    public function label(): string { return match ($this) {
            self::MonthlyFixed => 'Monthly Fixed',
            self::PerClass => 'Per Class',
            self::PerStudent => 'Per Student',
            self::PerBatch => 'Per Batch',
    }; }
    public static function options(): array { return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all(); }
}
