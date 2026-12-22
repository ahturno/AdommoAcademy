<?php

namespace Database\Factories;

use App\Modules\Academic\Models\AcademicSession;
use App\Modules\Platform\Models\Institute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AcademicSession> */
class AcademicSessionFactory extends Factory
{
    protected $model = AcademicSession::class;

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'name' => (string) fake()->unique()->numberBetween(2020, 2099),
            'starts_on' => now()->startOfYear(),
            'ends_on' => now()->endOfYear(),
            'is_current' => false,
        ];
    }
}
