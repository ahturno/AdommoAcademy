<?php

use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Subject;
use App\Modules\Admission\Models\OnlineAdmissionRequest;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Exam\Models\CombineResult;
use App\Modules\Exam\Models\Exam;
use App\Modules\Exam\Models\ExamMark;
use App\Modules\Exam\Models\ExamPaper;
use App\Modules\Exam\Services\CombineResultService;
use App\Modules\Hr\Models\AdvanceSalary;
use App\Modules\Hr\Models\Staff;
use App\Modules\Hr\Models\StaffAttendance;
use App\Modules\Hr\Models\Teacher;
use App\Modules\Hr\Models\TeacherAttendance;
use App\Modules\Platform\Models\Institute;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
afterEach(fn () => TenantContext::clear());

function part2Setup(): array
{
    $batch = Batch::factory()->create();
    $institute = Institute::findOrFail($batch->institute_id);
    $subject = Subject::factory()->create(['institute_id' => $institute->id]);
    $admission = app(AdmissionService::class)->admit($institute, $batch,
        ['name_en' => 'Rahim Uddin'],
        ['name' => 'Guardian', 'relation' => 'father', 'phone' => '01812345678']);

    return [$institute, $batch, $subject, $admission['student']];
}

function part2Teacher(Institute $institute, string $code = 'T-001', string $name = 'Karim Sir'): Teacher
{
    return Teacher::create(['institute_id' => $institute->id, 'teacher_code' => $code,
        'name' => $name, 'status' => 'active']);
}

it('creates staff and records staff attendance', function () {
    [$institute] = part2Setup();
    $staff = Staff::create(['institute_id' => $institute->id, 'name' => 'Office Assistant',
        'phone' => '01710000001', 'email' => 'staff@example.com', 'designation' => 'Office Assistant',
        'salary' => 12000, 'joining_date' => '2027-01-01', 'status' => 'active']);
    $attendance = StaffAttendance::create(['institute_id' => $institute->id, 'staff_id' => $staff->id,
        'date' => '2027-01-05', 'status' => 'present']);

    expect($staff->uuid)->not->toBeEmpty()
        ->and((float) $staff->salary)->toBe(12000.0)
        ->and($staff->attendance()->count())->toBe(1)
        ->and($attendance->staff->name)->toBe('Office Assistant')
        ->and($attendance->date->toDateString())->toBe('2027-01-05');
});

it('records teacher attendance with present absent late statuses', function () {
    [$institute] = part2Setup();
    $teacher = part2Teacher($institute);
    foreach (['present', 'absent', 'late'] as $i => $status) {
        TeacherAttendance::create(['institute_id' => $institute->id, 'teacher_id' => $teacher->id,
            'date' => '2027-01-0'.($i + 1), 'status' => $status, 'note' => $status === 'late' ? 'Traffic' : null]);
    }

    expect(TeacherAttendance::count())->toBe(3)
        ->and(TeacherAttendance::where('status', 'late')->firstOrFail()->teacher->name)->toBe('Karim Sir')
        ->and(TeacherAttendance::statusOptions())->toBe(['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late']);
});

it('creates advance salary for a teacher and for staff', function () {
    [$institute] = part2Setup();
    $teacher = part2Teacher($institute);
    $staff = Staff::create(['institute_id' => $institute->id, 'name' => 'Guard', 'salary' => 9000]);

    $teacherAdvance = AdvanceSalary::create(['institute_id' => $institute->id, 'person_type' => 'teacher',
        'person_id' => $teacher->id, 'amount' => 5000, 'month' => '2027-01', 'status' => 'paid']);
    $staffAdvance = AdvanceSalary::create(['institute_id' => $institute->id, 'person_type' => 'staff',
        'person_id' => $staff->id, 'amount' => 2000, 'month' => '2027-01', 'note' => 'Emergency']);

    expect($teacherAdvance->person())->toBeInstanceOf(Teacher::class)
        ->and($teacherAdvance->person_name)->toBe('Karim Sir')
        ->and($staffAdvance->person())->toBeInstanceOf(Staff::class)
        ->and($staffAdvance->person_name)->toBe('Guard')
        ->and($staffAdvance->status)->toBe('pending');
});

it('rejects advance salary for a person from another institute', function () {
    [$institute] = part2Setup();
    $other = Institute::factory()->create();
    $foreignTeacher = part2Teacher($other, 'T-999', 'Foreign Sir');

    expect(fn () => AdvanceSalary::create(['institute_id' => $institute->id, 'person_type' => 'teacher',
        'person_id' => $foreignTeacher->id, 'amount' => 1000, 'month' => '2027-01']))
        ->toThrow(DomainException::class);
});

it('approves and rejects online admission requests', function () {
    [$institute] = part2Setup();
    $request = OnlineAdmissionRequest::create(['institute_id' => $institute->id,
        'applicant_name' => 'New Student', 'phone' => '01710000002', 'class_interest' => 'Class 9',
        'guardian_phone' => '01710000003']);
    expect($request->status)->toBe('pending');

    $request->approve();
    expect($request->fresh()->status)->toBe('approved');

    $second = OnlineAdmissionRequest::create(['institute_id' => $institute->id,
        'applicant_name' => 'Other Student', 'class_interest' => 'Class 10']);
    $second->reject();
    expect($second->fresh()->status)->toBe('rejected');
});

it('computes combined merit across exams', function () {
    [$institute, $batch, $subject, $student] = part2Setup();
    $second = app(AdmissionService::class)->admit($institute, $batch,
        ['name_en' => 'Second Student'],
        ['name' => 'Guardian Two', 'relation' => 'mother', 'phone' => '01812345679'])['student'];

    $examIds = [];
    // Student one: 80 + 90 = 170; student two: 70 + 60 = 130 (full 200).
    foreach ([['Exam One', 80, 70], ['Exam Two', 90, 60]] as [$name, $firstTotal, $secondTotal]) {
        $exam = Exam::create(['institute_id' => $institute->id, 'name' => $name,
            'exam_type' => 'monthly', 'starts_on' => '2027-01-15', 'status' => 'published']);
        $examIds[] = $exam->id;
        $paper = ExamPaper::create(['institute_id' => $institute->id, 'exam_id' => $exam->id,
            'subject_id' => $subject->id, 'full_marks' => 100, 'pass_marks' => 33]);
        ExamMark::create(['institute_id' => $institute->id, 'exam_paper_id' => $paper->id,
            'student_id' => $student->id, 'batch_id' => $batch->id, 'total_marks' => $firstTotal]);
        ExamMark::create(['institute_id' => $institute->id, 'exam_paper_id' => $paper->id,
            'student_id' => $second->id, 'batch_id' => $batch->id, 'total_marks' => $secondTotal]);
    }

    $combine = CombineResult::create(['institute_id' => $institute->id, 'name' => 'January Combined',
        'exam_ids' => $examIds, 'batch_id' => $batch->id, 'status' => 'published']);
    $merit = app(CombineResultService::class)->merit($combine);

    expect($merit)->toHaveCount(2)
        ->and($merit[0]['student']->id)->toBe($student->id)
        ->and($merit[0]['total'])->toBe(170.0)
        ->and($merit[0]['full'])->toBe(200.0)
        ->and($merit[0]['rank'])->toBe(1)
        ->and($merit[0]['percent'])->toBe(85.0)
        ->and($merit[1]['student']->id)->toBe($second->id)
        ->and($merit[1]['total'])->toBe(130.0)
        ->and($merit[1]['rank'])->toBe(2);
});

it('keeps part 2 modules tenant isolated', function () {
    [$institute] = part2Setup();
    $other = Institute::factory()->create();
    $teacher = part2Teacher($institute);
    $otherTeacher = part2Teacher($other, 'T-001', 'Other Sir');
    $staff = Staff::create(['institute_id' => $institute->id, 'name' => 'Mine']);
    Staff::create(['institute_id' => $other->id, 'name' => 'Theirs']);
    TeacherAttendance::create(['institute_id' => $institute->id, 'teacher_id' => $teacher->id,
        'date' => '2027-01-05', 'status' => 'present']);
    TeacherAttendance::create(['institute_id' => $other->id, 'teacher_id' => $otherTeacher->id,
        'date' => '2027-01-05', 'status' => 'absent']);
    StaffAttendance::create(['institute_id' => $institute->id, 'staff_id' => $staff->id,
        'date' => '2027-01-05', 'status' => 'late']);
    AdvanceSalary::create(['institute_id' => $institute->id, 'person_type' => 'staff',
        'person_id' => $staff->id, 'amount' => 1000, 'month' => '2027-01']);
    OnlineAdmissionRequest::create(['institute_id' => $institute->id, 'applicant_name' => 'Mine']);
    OnlineAdmissionRequest::create(['institute_id' => $other->id, 'applicant_name' => 'Theirs']);
    CombineResult::create(['institute_id' => $institute->id, 'name' => 'Mine', 'exam_ids' => []]);
    CombineResult::create(['institute_id' => $other->id, 'name' => 'Theirs', 'exam_ids' => []]);

    TenantContext::set($institute->id);
    expect(Staff::count())->toBe(1)->and(Staff::first()->name)->toBe('Mine')
        ->and(TeacherAttendance::count())->toBe(1)
        ->and(StaffAttendance::count())->toBe(1)
        ->and(AdvanceSalary::count())->toBe(1)
        ->and(OnlineAdmissionRequest::count())->toBe(1)
        ->and(CombineResult::count())->toBe(1);

    // institute_id is filled from the tenant context on create.
    $auto = Staff::create(['name' => 'Auto Tenant']);
    expect($auto->institute_id)->toBe($institute->id);
});

it('loads part 2 Filament resources and pages for a logged-in user', function () {
    [$institute, $batch, $subject, $student] = part2Setup();
    $combine = CombineResult::create(['institute_id' => $institute->id, 'name' => 'Combined',
        'exam_ids' => [], 'status' => 'draft']);
    $user = User::factory()->create(['institute_id' => $institute->id]);

    foreach (['staff', 'staff-attendance', 'teacher-attendance', 'advance-salaries',
        'online-admission-requests', 'combine-results', 'id-cards', 'student-reports', 'accountant'] as $slug) {
        $this->actingAs($user)->get("/admin/{$slug}")->assertOk();
    }
    foreach (['staff', 'staff-attendance', 'teacher-attendance', 'advance-salaries',
        'online-admission-requests', 'combine-results'] as $slug) {
        $this->actingAs($user)->get("/admin/{$slug}/create")->assertOk();
    }
    $this->actingAs($user)->get("/admin/combine-results/{$combine->id}")->assertOk()
        ->assertSee('Combined Merit');
    $this->actingAs($user)->get('/admin/id-cards')->assertOk()->assertSee('Rahim Uddin');
    $this->actingAs($user)->get('/admin/accountant')->assertOk()->assertSee('Total Fee Collected');
});
