<?php

use App\Enums\ExamStatus;
use App\Enums\SalaryStatus;
use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Subject;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Exam\Models\Exam;
use App\Modules\Exam\Models\ExamPaper;
use App\Modules\Exam\Services\ExamService;
use App\Modules\Hr\Models\Teacher;
use App\Modules\Hr\Models\TeacherAssignment;
use App\Modules\Hr\Services\SalaryService;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\Notice;
use App\Modules\Platform\Services\RbacService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
afterEach(fn () => TenantContext::clear());

function launchSetup(): array
{
    $batch = Batch::factory()->create();
    $institute = Institute::findOrFail($batch->institute_id);
    $subject = Subject::factory()->create(['institute_id' => $institute->id]);
    $admission = app(AdmissionService::class)->admit($institute, $batch,
        ['name_en' => 'Rahim Uddin', 'name_bn' => 'রহিম উদ্দিন'],
        ['name' => 'Guardian', 'relation' => 'father', 'phone' => '01812345678']);
    return [$institute, $batch, $subject, $admission['student']];
}

it('enters marks, calculates grade and merit, publishes result', function () {
    [$institute, $batch, $subject, $student] = launchSetup();
    $svc = app(ExamService::class);
    $svc->ensureCategories($institute);
    $exam = Exam::create(['institute_id' => $institute->id, 'name' => 'Monthly Exam Jan',
        'exam_type' => 'monthly', 'starts_on' => '2027-01-15', 'status' => 'published']);
    $exam->batches()->attach($batch->id, ['institute_id' => $institute->id]);
    $paper = ExamPaper::create(['institute_id' => $institute->id, 'exam_id' => $exam->id,
        'subject_id' => $subject->id, 'full_marks' => 100, 'pass_marks' => 33]);
    $mark = $svc->enterMark($paper, $student, mcq: 28, written: 57, batchId: $batch->id);
    expect((float) $mark->total_marks)->toBe(85.0)->and($mark->grade)->toBe('A+');
    $merit = $svc->meritList($exam);
    expect($merit[0]['rank'])->toBe(1)->and($merit[0]['percent'])->toBe(85.0);
    $svc->publishResult($exam);
    expect($exam->fresh()->status)->toBe(ExamStatus::ResultPublished);
    expect(fn () => $svc->enterMark($paper, $student, mcq: 60, written: 60))
        ->toThrow(DomainException::class);
});

it('generates teacher salary from assignments and records payments', function () {
    [$institute, $batch, $subject] = launchSetup();
    $teacher = Teacher::create(['institute_id' => $institute->id, 'teacher_code' => 'T-001',
        'name' => 'Karim Sir', 'status' => 'active']);
    TeacherAssignment::create(['institute_id' => $institute->id, 'teacher_id' => $teacher->id,
        'batch_id' => $batch->id, 'subject_id' => $subject->id,
        'payment_type' => 'monthly_fixed', 'rate_amount' => 15000, 'starts_on' => '2027-01-01']);
    $svc = app(SalaryService::class);
    $record = $svc->generateMonthly($teacher, '2027-01', bonus: 1000, deduction: 500);
    expect((float) $record->net_amount)->toBe(15500.0);
    $svc->pay($record, 10000, 'bkash', 'TXN1');
    expect($record->fresh()->status)->toBe(SalaryStatus::PartiallyPaid)
        ->and($record->fresh()->dueAmount())->toBe(5500.0);
    $svc->pay($record->fresh(), 5500);
    expect($record->fresh()->status)->toBe(SalaryStatus::Paid);
});

it('seeds role presets and checks permissions', function () {
    [$institute] = launchSetup();
    $rbac = app(RbacService::class);
    $teacher = User::factory()->create(['institute_id' => $institute->id]);
    $rbac->assignRole($teacher, 'teacher', $institute);
    expect($teacher->hasPermission('exam.marks_entry'))->toBeTrue()
        ->and($teacher->hasPermission('fee.receive'))->toBeFalse()
        ->and($teacher->canAccessPanel(app(\Filament\Panel::class)))->toBeTrue();
    $studentUser = User::factory()->create(['institute_id' => $institute->id]);
    $rbac->assignRole($studentUser, 'student', $institute);
    expect($studentUser->hasPermission('student_panel.view'))->toBeTrue();
});

it('student logs in and sees only own dashboard', function () {
    [$institute, $batch, $subject, $student] = launchSetup();
    $user = User::create(['institute_id' => $institute->id, 'name' => $student->name_en,
        'username' => $student->student_code, 'email' => 'rahim@example.com', 'password' => 'secret123']);
    $student->update(['user_id' => $user->id]);
    app(RbacService::class)->assignRole($user, 'student', $institute);
    Notice::create(['institute_id' => $institute->id, 'title' => 'ছুটির নোটিশ',
        'body' => 'আগামীকাল ছুটি', 'status' => 'published', 'published_at' => now()]);
    $this->get('/student')->assertRedirect('/student/login');
    $this->post('/student/login', ['identifier' => $student->student_code, 'password' => 'secret123'])
        ->assertRedirect('/student');
    $this->get('/student')->assertOk()->assertSee('Rahim Uddin')->assertSee('ছুটির নোটিশ');
    $this->get('/')->assertOk()->assertSee('ADOMMO ERP');
    $this->get('/health')->assertOk()->assertJson(['status' => 'ok']);
});

it('keeps exam and teacher data tenant isolated', function () {
    [$institute] = launchSetup();
    $other = Institute::factory()->create();
    Teacher::create(['institute_id' => $institute->id, 'teacher_code' => 'T-1', 'name' => 'A']);
    Teacher::create(['institute_id' => $other->id, 'teacher_code' => 'T-1', 'name' => 'B']);
    TenantContext::set($institute->id);
    expect(Teacher::count())->toBe(1)->and(Teacher::first()->name)->toBe('A');
});
