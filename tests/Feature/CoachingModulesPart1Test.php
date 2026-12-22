<?php

use App\Modules\Academic\Models\AcademicGroup;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\HomeworkTask;
use App\Modules\Academic\Models\Subject;
use App\Modules\Admission\Models\Student;
use App\Modules\Finance\Models\FinanceCategory;
use App\Modules\Finance\Models\FinanceRecord;
use App\Modules\Hr\Models\Teacher;
use App\Modules\Leads\Models\Lead;
use App\Modules\Materials\Models\Material;
use App\Modules\Materials\Models\MaterialCategory;
use App\Modules\Materials\Models\MaterialDistribution;
use App\Modules\Platform\Models\Institute;
use App\Modules\Routine\Models\ClassRoutine;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
afterEach(fn () => TenantContext::clear());

function coachingPart1Setup(): array
{
    $batch = Batch::factory()->create();
    $institute = Institute::findOrFail($batch->institute_id);
    $subject = Subject::factory()->create(['institute_id' => $institute->id]);
    $student = Student::factory()->create(['institute_id' => $institute->id]);

    return [$institute, $batch, $subject, $student];
}

it('creates an academic group with optional class', function () {
    [$institute, $batch] = coachingPart1Setup();
    $group = AcademicGroup::create([
        'institute_id' => $institute->id,
        'academic_class_id' => $batch->academic_class_id,
        'name' => 'Science Group', 'code' => 'SCI',
    ]);
    expect($group->status)->toBe('active')
        ->and($group->academicClass->id)->toBe($batch->academic_class_id);
});

it('creates a class routine entry', function () {
    [$institute, $batch, $subject] = coachingPart1Setup();
    $teacher = Teacher::create(['institute_id' => $institute->id, 'teacher_code' => 'T-100',
        'name' => 'Karim Sir', 'status' => 'active']);
    $routine = ClassRoutine::create([
        'institute_id' => $institute->id, 'batch_id' => $batch->id, 'subject_id' => $subject->id,
        'teacher_id' => $teacher->id, 'day_of_week' => 'saturday',
        'start_time' => '16:00', 'end_time' => '17:00', 'room' => 'Room 2',
    ]);
    expect($routine->teacher->name)->toBe('Karim Sir')
        ->and($routine->batch->id)->toBe($batch->id);
});

it('creates homework and class tasks', function () {
    [$institute, $batch, $subject] = coachingPart1Setup();
    $homework = HomeworkTask::create([
        'institute_id' => $institute->id, 'batch_id' => $batch->id, 'subject_id' => $subject->id,
        'title' => 'Chapter 3 exercises', 'type' => 'homework',
        'assigned_on' => '2026-12-22', 'due_on' => '2026-12-24',
    ]);
    $classTask = HomeworkTask::create([
        'institute_id' => $institute->id, 'batch_id' => $batch->id, 'subject_id' => $subject->id,
        'title' => 'In-class quiz prep', 'type' => 'class_task', 'assigned_on' => '2026-12-22',
    ]);
    expect($homework->status)->toBe('assigned')
        ->and($homework->due_on->toDateString())->toBe('2026-12-24')
        ->and($classTask->type)->toBe('class_task');
});

it('creates a lead with follow-up', function () {
    [$institute] = coachingPart1Setup();
    $lead = Lead::create([
        'institute_id' => $institute->id, 'name' => 'Hasan', 'phone' => '01712345678',
        'class_interest' => 'Class 9', 'source' => 'Facebook', 'follow_up_on' => '2026-12-25',
    ]);
    expect($lead->status)->toBe('new')
        ->and($lead->follow_up_on->toDateString())->toBe('2026-12-25');
});

it('records income and expense with categories', function () {
    [$institute] = coachingPart1Setup();
    $incomeCategory = FinanceCategory::create(['institute_id' => $institute->id, 'type' => 'income', 'name' => 'Book Sales']);
    $expenseCategory = FinanceCategory::create(['institute_id' => $institute->id, 'type' => 'expense', 'name' => 'Rent']);
    // Type passed wrong on purpose: record type must mirror its category.
    $income = FinanceRecord::create([
        'institute_id' => $institute->id, 'finance_category_id' => $incomeCategory->id,
        'type' => 'expense', 'amount' => 5000, 'record_date' => '2026-12-22',
        'method' => 'bkash', 'paid_to_source' => 'Student guardians',
    ]);
    $expense = FinanceRecord::create([
        'institute_id' => $institute->id, 'finance_category_id' => $expenseCategory->id,
        'type' => 'expense', 'amount' => 12000, 'record_date' => '2026-12-22',
        'method' => 'cash', 'paid_to_source' => 'Building owner',
    ]);
    expect($income->type)->toBe('income')
        ->and((float) FinanceRecord::income()->sum('amount'))->toBe(5000.0)
        ->and((float) FinanceRecord::expense()->sum('amount'))->toBe(12000.0)
        ->and($expense->category->name)->toBe('Rent');
});

it('decrements material stock on distribution and restores on delete', function () {
    [$institute, , , $student] = coachingPart1Setup();
    $category = MaterialCategory::create(['institute_id' => $institute->id, 'name' => 'Books']);
    $material = Material::create([
        'institute_id' => $institute->id, 'material_category_id' => $category->id,
        'name' => 'SSC Suggestion Book', 'price' => 350, 'stock' => 10,
    ]);
    $distribution = MaterialDistribution::create([
        'institute_id' => $institute->id, 'material_id' => $material->id,
        'student_id' => $student->id, 'quantity' => 3, 'distributed_on' => '2026-12-22',
    ]);
    expect($material->fresh()->stock)->toBe(7)
        ->and((float) $distribution->unit_price)->toBe(350.0);

    $distribution->delete();
    expect($material->fresh()->stock)->toBe(10);
});

it('blocks material distribution beyond available stock', function () {
    [$institute, , , $student] = coachingPart1Setup();
    $material = Material::create(['institute_id' => $institute->id, 'name' => 'Notebook', 'stock' => 2]);
    expect(fn () => MaterialDistribution::create([
        'institute_id' => $institute->id, 'material_id' => $material->id,
        'student_id' => $student->id, 'quantity' => 5, 'distributed_on' => '2026-12-22',
    ]))->toThrow(DomainException::class);
    expect($material->fresh()->stock)->toBe(2)
        ->and(MaterialDistribution::count())->toBe(0);
});

it('isolates new modules by tenant', function () {
    [$institute] = coachingPart1Setup();
    $other = Institute::factory()->create();
    Lead::create(['institute_id' => $institute->id, 'name' => 'Mine', 'phone' => '01711111111']);
    Lead::create(['institute_id' => $other->id, 'name' => 'Theirs', 'phone' => '01722222222']);
    AcademicGroup::create(['institute_id' => $other->id, 'name' => 'Other Group']);
    Material::create(['institute_id' => $other->id, 'name' => 'Other Material', 'stock' => 1]);

    TenantContext::set($institute->id);
    expect(Lead::count())->toBe(1)
        ->and(Lead::first()->name)->toBe('Mine')
        ->and(AcademicGroup::count())->toBe(0)
        ->and(Material::count())->toBe(0);

    // Auto-fill institute_id from tenant context on create.
    $lead = Lead::create(['name' => 'Auto', 'phone' => '01733333333']);
    expect($lead->institute_id)->toBe($institute->id);
});
