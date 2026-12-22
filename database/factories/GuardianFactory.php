<?php

namespace Database\Factories;

use App\Modules\Admission\Models\Guardian;
use App\Modules\Platform\Models\Institute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Guardian> */
class GuardianFactory extends Factory
{
    protected $model = Guardian::class;

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'name' => fake()->name(),
            'relation' => fake()->randomElement(['father', 'mother', 'guardian']),
            'phone' => fake()->numerify('01#########'),
        ];
    }
}
