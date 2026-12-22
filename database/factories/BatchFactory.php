<?php

namespace Database\Factories;

use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\AcademicSession;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Branch;
use App\Modules\Platform\Models\Institute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Batch> */
class BatchFactory extends Factory
{
    protected $model = Batch::class;

    public function configure(): static
    {
        return $this->afterMaking(function (Batch $batch) {
            $batch->branch_id ??= Branch::factory()->create(['institute_id' => $batch->institute_id])->id;
            $batch->academic_session_id ??= AcademicSession::factory()->create(['institute_id' => $batch->institute_id])->id;
            $batch->academic_class_id ??= AcademicClass::factory()->create(['institute_id' => $batch->institute_id])->id;
        });
    }

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'name' => fake()->words(2, true),
            'code' => strtoupper(fake()->unique()->lexify('???-###')),
            'capacity' => 10,
            'allow_over_capacity' => true,
            'waitlist_enabled' => true,
            'status' => 'active',
        ];
    }
}
