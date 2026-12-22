<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Subject;
use App\Modules\Platform\Models\Institute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Subject> */
class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'name' => fake()->unique()->word(),
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'status' => 'active',
        ];
    }
}
