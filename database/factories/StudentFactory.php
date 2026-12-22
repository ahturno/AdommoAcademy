<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Branch;
use App\Modules\Admission\Models\Student;
use App\Modules\Platform\Models\Institute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Student> */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function configure(): static
    {
        return $this->afterMaking(function (Student $student) {
            $student->branch_id ??= Branch::factory()->create(['institute_id' => $student->institute_id])->id;
        });
    }

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'name_en' => fake()->name(),
            'student_code' => 'STU-'.fake()->unique()->numerify('####'),
            'gender' => fake()->randomElement(['male', 'female']),
            'phone' => fake()->numerify('01#########'),
            'admission_date' => now()->toDateString(),
            'status' => 'active',
        ];
    }
}
