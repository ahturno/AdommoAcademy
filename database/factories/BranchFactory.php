<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Branch;
use App\Modules\Platform\Models\Institute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Branch> */
class BranchFactory extends Factory
{
    protected $model = Branch::class;

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'name' => fake()->city().' শাখা',
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'is_main' => false,
            'status' => 'active',
        ];
    }
}
