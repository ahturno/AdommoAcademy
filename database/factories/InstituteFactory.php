<?php

namespace Database\Factories;

use App\Modules\Platform\Models\Institute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Institute> */
class InstituteFactory extends Factory
{
    protected $model = Institute::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'slug' => fake()->unique()->slug(2),
            'status' => 'active',
        ];
    }
}
