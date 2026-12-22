<?php

namespace Database\Factories;

use App\Modules\Fee\Models\FeeCategory;
use App\Modules\Platform\Models\Institute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FeeCategory> */
class FeeCategoryFactory extends Factory
{
    protected $model = FeeCategory::class;

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'name' => 'মাসিক বেতন',
            'slug' => 'cat-'.fake()->unique()->numerify('####'),
            'is_recurring' => true,
            'sort_order' => 1,
            'status' => 'active',
        ];
    }
}
