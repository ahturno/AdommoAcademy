<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StudentEnrollment> */
class StudentEnrollmentFactory extends Factory
{
    protected $model = StudentEnrollment::class;

    public function configure(): static
    {
        return $this->afterMaking(function (StudentEnrollment $enrollment) {
            if (! $enrollment->batch_id) {
                $batch = Batch::factory()->create(
                    $enrollment->institute_id ? ['institute_id' => $enrollment->institute_id] : []
                );
                $enrollment->batch_id = $batch->id;
                $enrollment->institute_id = $batch->institute_id;
                $enrollment->academic_session_id = $batch->academic_session_id;
            }
            if (! $enrollment->student_id) {
                $enrollment->student_id = Student::factory()->create([
                    'institute_id' => $enrollment->institute_id,
                ])->id;
            }
            $enrollment->academic_session_id ??= Batch::withoutGlobalScopes()->find($enrollment->batch_id)->academic_session_id;
            $enrollment->institute_id ??= Batch::withoutGlobalScopes()->find($enrollment->batch_id)->institute_id;
        });
    }

    public function definition(): array
    {
        return [
            'status' => 'active',
            'enrolled_on' => now()->toDateString(),
            'discount_percent' => 0,
        ];
    }
}
