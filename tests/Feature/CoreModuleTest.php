<?php

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Branch;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Models\StudentEnrollment;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Platform\Models\Institute;
use App\Support\TenantContext;
use Database\Seeders\AdommoAcademySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

afterEach(fn () => TenantContext::clear());

function makeBatch(array $attrs = []): Batch
{
    return Batch::factory()->create($attrs);
}

function admitStudent(Batch $batch, string $name = 'Test Student', array $options = []): array
{
    $institute = Institute::findOrFail($batch->institute_id);

    return app(AdmissionService::class)->admit(
        $institute,
        $batch,
        ['name_en' => $name, 'phone' => '017'.random_int(10000000, 99999999)],
        ['name' => 'Guardian of '.$name, 'relation' => 'father', 'phone' => '018'.random_int(10000000, 99999999)],
        $options,
    );
}

it('isolates tenant data with the global scope', function () {
    $batchA = makeBatch();
    $batchB = makeBatch();
    admitStudent($batchA, 'Student A');
    admitStudent($batchB, 'Student B');

    TenantContext::set($batchA->institute_id);

    expect(Student::count())->toBe(1)
        ->and(Student::first()->name_en)->toBe('Student A')
        ->and(Batch::count())->toBe(1)
        ->and(Branch::count())->toBe(1);
});

it('blocks cross-tenant relations at the database level (composite FK)', function () {
    $batchA = makeBatch();
    $otherBranch = Branch::factory()->create(); // অন্য institute-এর branch

    expect(fn () => Batch::create([
        'institute_id' => $batchA->institute_id,
        'branch_id' => $otherBranch->id,
        'academic_session_id' => $batchA->academic_session_id,
        'academic_class_id' => $batchA->academic_class_id,
        'name' => 'Cross Tenant Batch',
        'code' => 'XT-1',
    ]))->toThrow(QueryException::class);
});

it('admits a student with auto student code, guardian and active enrollment', function () {
    $batch = makeBatch();

    $first = admitStudent($batch, 'Rahim Uddin');
    $second = admitStudent($batch, 'Karim Uddin');

    expect($first['student']->student_code)->toMatch('/^STU-\d{4}-0001$/')
        ->and($second['student']->student_code)->toMatch('/^STU-\d{4}-0002$/')
        ->and($first['enrollment']->status)->toBe(EnrollmentStatus::Active)
        ->and($first['enrollment']->batch_id)->toBe($batch->id)
        ->and($first['guardian'])->not->toBeNull()
        ->and($first['student']->primaryGuardian()?->id)->toBe($first['guardian']->id)
        ->and($first['warnings'])->toBeEmpty();
});

it('reuses the same guardian for siblings by phone', function () {
    $batch = makeBatch();
    $institute = Institute::findOrFail($batch->institute_id);
    $service = app(AdmissionService::class);
    $guardian = ['name' => 'Abdul Kader', 'relation' => 'father', 'phone' => '01711111111'];

    $a = $service->admit($institute, $batch, ['name_en' => 'Sibling One'], $guardian);
    $b = $service->admit($institute, $batch, ['name_en' => 'Sibling Two'], $guardian);

    expect($a['guardian']->id)->toBe($b['guardian']->id)
        ->and($a['guardian']->students()->count())->toBe(2);
});

it('warns and waitlists when the batch is full instead of blocking (soft capacity)', function () {
    $batch = makeBatch(['capacity' => 2]);
    admitStudent($batch, 'One');
    admitStudent($batch, 'Two');

    $third = admitStudent($batch, 'Three');

    expect($third['enrollment']->status)->toBe(EnrollmentStatus::Waitlisted)
        ->and($third['warnings'])->not->toBeEmpty()
        ->and($third['warnings'][0])->toContain('is full')
        ->and($batch->activeStudentCount())->toBe(2);
});

it('allows over-capacity admission when forced, with a warning', function () {
    $batch = makeBatch(['capacity' => 1, 'allow_over_capacity' => true]);
    admitStudent($batch, 'One');

    $second = admitStudent($batch, 'Two', ['force_over_capacity' => true]);

    expect($second['enrollment']->status)->toBe(EnrollmentStatus::Active)
        ->and($second['warnings'])->not->toBeEmpty()
        ->and($batch->activeStudentCount())->toBe(2);
});

it('defaults batch capacity to 10', function () {
    $batch = Batch::create([
        'institute_id' => ($b = makeBatch())->institute_id,
        'branch_id' => $b->branch_id,
        'academic_session_id' => $b->academic_session_id,
        'academic_class_id' => $b->academic_class_id,
        'name' => 'Default Capacity',
        'code' => 'DC-1',
    ]);

    expect($batch->capacity)->toBe(10)
        ->and($batch->allow_over_capacity)->toBeTrue()
        ->and($batch->waitlist_enabled)->toBeTrue();
});

it('deactivates a student but keeps enrollment history, and can reactivate', function () {
    $batch = makeBatch();
    $result = admitStudent($batch, 'Skipper');
    $student = $result['student'];

    app(AdmissionService::class)->deactivate($student, 'ক্লাসে আসে না');

    $student->refresh();
    expect($student->status)->toBe(StudentStatus::Deactivated)
        ->and($student->deactivated_at)->not->toBeNull()
        ->and(StudentEnrollment::where('student_id', $student->id)->count())->toBe(1) // history থাকে
        ->and($student->enrollments()->first()->status)->toBe(EnrollmentStatus::Deactivated)
        ->and($batch->activeStudentCount())->toBe(0);

    app(AdmissionService::class)->reactivate($student);
    expect($student->refresh()->status)->toBe(StudentStatus::Active);
});

it('promotes the first waitlisted student when a seat frees up', function () {
    $batch = makeBatch(['capacity' => 1]);
    $first = admitStudent($batch, 'First');
    $second = admitStudent($batch, 'Second');
    expect($second['enrollment']->status)->toBe(EnrollmentStatus::Waitlisted);

    app(AdmissionService::class)->deactivate($first['student']);
    $promoted = app(AdmissionService::class)->promoteFromWaitlist($batch);

    expect($promoted?->id)->toBe($second['enrollment']->id)
        ->and($promoted->status)->toBe(EnrollmentStatus::Active);
});

it('prevents duplicate active enrollment in the same batch', function () {
    $batch = makeBatch();
    $result = admitStudent($batch, 'Duplicate');

    expect(fn () => app(AdmissionService::class)->enroll($result['student'], $batch))
        ->toThrow(DomainException::class);
});

it('seeds Adommo Academy with demo class and batch idempotently', function () {
    $this->seed(AdommoAcademySeeder::class);
    $this->seed(AdommoAcademySeeder::class);

    $institute = Institute::where('slug', 'adommo-academy')->firstOrFail();
    expect(Institute::count())->toBe(1)
        ->and($institute->branches()->count())->toBe(1)
        ->and($institute->batches()->count())->toBe(1)
        ->and($institute->batches()->first()->capacity)->toBe(10);
});

it('loads core Filament resource pages for a logged-in user', function () {
    $this->seed(AdommoAcademySeeder::class);
    $user = User::factory()->create();

    foreach (['institutes', 'branches', 'academic-sessions', 'academic-classes', 'subjects', 'batches', 'students', 'guardians', 'student-enrollments'] as $slug) {
        $this->actingAs($user)->get("/admin/{$slug}")->assertOk();
        $this->actingAs($user)->get("/admin/{$slug}/create")->assertOk();
    }
});
