<?php

use App\Filament\Pages\AssignedTeacherListPage;
use App\Filament\Pages\ClassTaskListPage;
use App\Filament\Pages\MaterialsDistributedReportPage;
use App\Filament\Pages\PermissionAssignedListPage;
use App\Filament\Pages\SalaryReportPage;
use App\Filament\Resources\InstituteResource;
use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\HomeworkTask;
use App\Modules\Academic\Models\Subject;
use App\Modules\Admission\Models\Student;
use App\Modules\Exam\Models\Question;
use App\Modules\Hr\Models\SalaryRecord;
use App\Modules\Hr\Models\Teacher;
use App\Modules\Hr\Models\TeacherAssignment;
use App\Modules\Materials\Models\Material;
use App\Modules\Materials\Models\MaterialDistribution;
use App\Modules\Platform\Models\CourseContent;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\Permission;
use App\Modules\Platform\Models\Role;
use App\Modules\Sms\Services\SmsService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);
afterEach(fn () => TenantContext::clear());

it('has no visible Institute select anywhere in Filament forms', function () {
    $offenders = [];
    foreach (File::allFiles(app_path('Filament')) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        // Dashboard/Widgets belong to another workstream; still must not add one.
        $contents = $file->getContents();
        if (str_contains($contents, "Select::make('institute_id')")
            || str_contains($contents, 'Select::make("institute_id")')) {
            $offenders[] = $file->getRelativePathname();
        }
    }
    expect($offenders)->toBe([]);
});

it('hides Institutes from navigation but keeps the model', function () {
    $property = new ReflectionProperty(InstituteResource::class, 'shouldRegisterNavigation');
    expect($property->getValue())->toBeFalse()
        ->and(Institute::factory()->create())->toBeInstanceOf(Institute::class);
});

it('auto-assigns institute from the logged-in user, then first institute fallback', function () {
    $first = Institute::factory()->create();
    $mine = Institute::factory()->create();
    TenantContext::clear();

    // No user, no context: first institute fallback.
    $fallback = Subject::create(['name' => 'Fallback Subject', 'status' => 'active']);
    expect($fallback->institute_id)->toBe($first->id);

    // Logged-in user's institute wins over the fallback.
    $user = User::factory()->create(['institute_id' => $mine->id]);
    $this->actingAs($user);
    $own = Subject::create(['name' => 'My Subject', 'status' => 'active']);
    expect($own->institute_id)->toBe($mine->id)
        ->and(TenantContext::resolveId())->toBe($mine->id);
});

it('stores question bank MCQ and written questions with subject and chapter', function () {
    $batch = Batch::factory()->create();
    $subject = Subject::factory()->create(['institute_id' => $batch->institute_id]);
    TenantContext::set($batch->institute_id);

    $mcq = Question::create([
        'subject_id' => $subject->id, 'batch_id' => $batch->id, 'chapter' => 'Chapter 1',
        'type' => 'mcq', 'question' => '2 + 2 = ?',
        'option_a' => '3', 'option_b' => '4', 'option_c' => '5', 'option_d' => '6',
        'correct_answer' => 'b', 'marks' => 1,
    ]);
    expect($mcq->institute_id)->toBe($batch->institute_id)
        ->and($mcq->correctOptionText())->toBe('4')
        ->and($mcq->options())->toHaveCount(4);

    $written = Question::create([
        'subject_id' => $subject->id, 'chapter' => 'Chapter 2', 'type' => 'written',
        'question' => 'Explain photosynthesis.', 'correct_answer' => 'Model answer', 'marks' => 5,
    ]);
    expect($written->correctOptionText())->toBe('Model answer');
});

it('stores live/record/content with subject, link and file', function () {
    $batch = Batch::factory()->create();
    $subject = Subject::factory()->create(['institute_id' => $batch->institute_id]);
    TenantContext::set($batch->institute_id);

    $live = CourseContent::create([
        'type' => 'live_class', 'title' => 'Physics Live', 'batch_id' => $batch->id,
        'subject_id' => $subject->id, 'link' => 'https://meet.example.com/abc',
        'scheduled_at' => now()->addDay(),
    ]);
    $content = CourseContent::create([
        'type' => 'class_content', 'title' => 'Chapter Note', 'batch_id' => $batch->id,
        'subject_id' => $subject->id, 'file_path' => 'course-content/note.pdf',
    ]);
    expect($live->subject_id)->toBe($subject->id)
        ->and($content->file_path)->toBe('course-content/note.pdf');
});

it('builds class task, assigned teacher, materials, salary and permission reports', function () {
    $batch = Batch::factory()->create();
    $instituteId = $batch->institute_id;
    $subject = Subject::factory()->create(['institute_id' => $instituteId]);
    TenantContext::set($instituteId);

    HomeworkTask::create([
        'institute_id' => $instituteId, 'batch_id' => $batch->id, 'subject_id' => $subject->id,
        'title' => 'In-class quiz', 'type' => 'class_task', 'assigned_on' => now()->toDateString(),
    ]);
    $taskPage = new ClassTaskListPage;
    $taskPage->data = ['type' => 'class_task'];
    expect($taskPage->tableData()['rows'])->toHaveCount(1);

    $teacher = Teacher::create(['institute_id' => $instituteId, 'teacher_code' => 'T-9', 'name' => 'Karim Sir', 'status' => 'active']);
    TeacherAssignment::create([
        'institute_id' => $instituteId, 'teacher_id' => $teacher->id, 'batch_id' => $batch->id,
        'subject_id' => $subject->id, 'payment_type' => 'monthly_fixed', 'rate_amount' => 15000, 'starts_on' => now()->toDateString(), 'status' => 'active',
    ]);
    $assignedPage = new AssignedTeacherListPage;
    $assignedPage->data = ['status' => 'active'];
    expect($assignedPage->tableData()['rows'][0][0])->toBe('Karim Sir');

    $student = Student::factory()->create(['institute_id' => $instituteId]);
    $material = Material::create(['institute_id' => $instituteId, 'name' => 'Notebook', 'stock' => 10, 'price' => 100]);
    MaterialDistribution::create([
        'institute_id' => $instituteId, 'material_id' => $material->id, 'student_id' => $student->id,
        'quantity' => 2, 'unit_price' => 100, 'distributed_on' => now()->toDateString(),
    ]);
    $materialsPage = new MaterialsDistributedReportPage;
    $materialsPage->data = [];
    expect($materialsPage->tableData()['rows'][0][5])->toBe('Tk 200.00');

    SalaryRecord::create([
        'institute_id' => $instituteId, 'teacher_id' => $teacher->id,
        'salary_month' => now()->format('Y-m'), 'base_amount' => 20000, 'bonus_amount' => 1000,
        'deduction_amount' => 500, 'net_amount' => 20500, 'paid_amount' => 20000, 'status' => 'partially_paid',
    ]);
    $salaryPage = new SalaryReportPage;
    $salaryPage->data = ['month' => now()->format('Y-m')];
    expect($salaryPage->tableData()['rows'][0][8])->toBe('Tk 500.00');

    $permission = Permission::create(['key' => 'students.view', 'module' => 'students', 'name' => 'View Students']);
    $role = Role::create(['institute_id' => $instituteId, 'name' => 'Manager', 'slug' => 'manager']);
    $role->permissions()->attach($permission->id);
    $permissionPage = new PermissionAssignedListPage;
    $permissionPage->data = [];
    $rows = collect($permissionPage->tableData()['rows']);
    expect($rows->firstWhere(0, 'Manager')[3])->toContain('View Students');
});

it('collects bulk SMS recipients for all active students of the institute', function () {
    $batch = Batch::factory()->create();
    $institute = Institute::findOrFail($batch->institute_id);
    $student = Student::factory()->create(['institute_id' => $institute->id, 'phone' => '01710000009']);
    \App\Modules\Admission\Models\StudentEnrollment::factory()->create([
        'institute_id' => $institute->id, 'student_id' => $student->id,
        'batch_id' => $batch->id, 'status' => 'active',
    ]);

    $recipients = app(SmsService::class)->guardianRecipientsForInstitute($institute);
    expect(collect($recipients)->pluck('phone'))->toContain('01710000009');
});

it('registers routes for the new report pages', function () {
    $names = collect(\Illuminate\Support\Facades\Route::getRoutes())->map(fn ($r) => $r->getName())->filter()->all();
    foreach ([
        'filament.admin.pages.class-task-list',
        'filament.admin.pages.assigned-teacher-list',
        'filament.admin.pages.materials-distributed-report',
        'filament.admin.pages.salary-report',
        'filament.admin.pages.permission-assigned-list',
    ] as $name) {
        expect($names)->toContain($name);
    }
});
