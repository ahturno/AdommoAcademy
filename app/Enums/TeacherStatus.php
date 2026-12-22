<?php
namespace App\Enums;
enum TeacherStatus: string {
    case Active = 'active';
    case Inactive = 'inactive';
    case Left = 'left';
    public function label(): string { return match ($this) {
            self::Active => 'সক্রিয়',
            self::Inactive => 'নিষ্ক্রিয়',
            self::Left => 'ছেড়ে গেছেন',
    }; }
    public static function options(): array { return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all(); }
}
