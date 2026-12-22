<?php

namespace Database\Factories;

use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Platform\Models\Institute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AcademicClass> */
class AcademicClassFactory extends Factory
{
    protected $model = AcademicClass::class;

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'name' => 'Class '.fake()->unique()->numberBetween(1, 99),
            'level_order' => fake()->numberBetween(1, 12),
            'status' => 'active',
        ];
    }
}
