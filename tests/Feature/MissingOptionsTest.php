<?php
use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Subject;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Models\StudentEnrollment;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Platform\Models\CourseContent;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\InstituteSetting;
use App\Modules\Platform\Models\NoticeCategory;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);
afterEach(fn () => TenantContext::clear());

it('registers all missing CoachingSheba-style option routes', function () {
    $names = collect(Route::getRoutes())->map(fn ($r) => $r->getName())->filter()->all();
    foreach ([
        'filament.admin.pages.new-admission','filament.admin.pages.bulk-admission',
        'filament.admin.pages.blank-admission-form','filament.admin.pages.deactive-list',
        'filament.admin.pages.batch-transfer','filament.admin.pages.manage-subjects',
        'filament.admin.pages.class-promotion','filament.admin.pages.academic-overview',
        'filament.admin.pages.branch-add-students','filament.admin.pages.monthly-attendance-list',
        'filament.admin.pages.attendance-blank-sheet','filament.admin.pages.attendance-settings',
        'filament.admin.pages.payment-reports','filament.admin.pages.attendance-reports',
        'filament.admin.pages.result-reports','filament.admin.pages.monthly-report-card',
        'filament.admin.pages.monthly-homework-report','filament.admin.pages.pending-attendances',
        'filament.admin.pages.teacher-monthly-attendance','filament.admin.pages.staff-monthly-attendance',
        'filament.admin.pages.bulk-student-fees','filament.admin.pages.regenerate-fees',
        'filament.admin.pages.transaction-trash','filament.admin.pages.due-list-sms',
        'filament.admin.pages.sms-settings','filament.admin.pages.payment-setup',
        'filament.admin.pages.admission-form-setup','filament.admin.pages.website-settings',
        'filament.admin.pages.id-card-design','filament.admin.pages.change-password',
        'filament.admin.pages.activity-logs','filament.admin.pages.assign-material-to-batch',
        'filament.admin.pages.material-purchase-history','filament.admin.pages.live-class',
        'filament.admin.pages.record-class','filament.admin.pages.class-content',
        'filament.admin.pages.question-bank','filament.admin.pages.subscription',
        'filament.admin.pages.tutorials','filament.admin.pages.feedback-suggestions',
        'filament.admin.resources.exam-categories.index',
        'filament.admin.resources.notice-categories.index',
        'filament.admin.resources.teacher-assignments.index',
        'filament.admin.resources.online-payment-requests.index',
    ] as $name) {
        expect($names)->toContain($name);
    }
});

it('transfers a student to a new batch keeping history', function () {
    $batchA = Batch::factory()->create();
    $institute = Institute::findOrFail($batchA->institute_id);
    $batchB = Batch::factory()->create(['institute_id' => $institute->id]);
    $service = app(AdmissionService::class);
    $admitted = $service->admit($institute, $batchA, ['name_en' => 'Transfer Student']);
    $result = $service->transferBatch($admitted['student'], $batchB, 'Time change');
    expect($result['enrollment']->batch_id)->toBe($batchB->id)
        ->and($result['enrollment']->status)->toBe(EnrollmentStatus::Active)
        ->and($admitted['enrollment']->fresh()->status)->toBe(EnrollmentStatus::Transferred);
});

it('promotes a whole batch and deactivates/reactivates', function () {
    $batchA = Batch::factory()->create();
    $institute = Institute::findOrFail($batchA->institute_id);
    $batchB = Batch::factory()->create(['institute_id' => $institute->id]);
    $service = app(AdmissionService::class);
    $one = $service->admit($institute, $batchA, ['name_en' => 'Student One']);
    $service->admit($institute, $batchA, ['name_en' => 'Student Two']);
    $r = $service->promoteBatch($batchA, $batchB);
    expect($r['moved'])->toBe(2)
        ->and(StudentEnrollment::withoutGlobalScopes()->where('batch_id',$batchB->id)->where('status','active')->count())->toBe(2);
    $service->deactivate($one['student'], 'Left');
    expect($one['student']->fresh()->status)->toBe(StudentStatus::Deactivated);
    $service->reactivate($one['student']);
    expect($one['student']->fresh()->status)->toBe(StudentStatus::Active);
});

it('manages batch subjects, settings, notice category and course content', function () {
    $batch = Batch::factory()->create();
    $subject = Subject::factory()->create(['institute_id' => $batch->institute_id]);
    $batch->subjects()->sync([$subject->id => ['institute_id' => $batch->institute_id]]);
    expect($batch->subjects()->withoutGlobalScopes()->count())->toBe(1);
    InstituteSetting::saveGroup($batch->institute_id, 'sms', ['sender_id' => 'ADOMMO', 'auto_absent' => true]);
    expect(InstituteSetting::group($batch->institute_id, 'sms')['sender_id'])->toBe('ADOMMO');
    $cat = NoticeCategory::create(['institute_id' => $batch->institute_id, 'name' => 'Holiday']);
    expect($cat->name)->toBe('Holiday');
    $live = CourseContent::create(['institute_id' => $batch->institute_id, 'type' => 'live_class', 'title' => 'Physics Live']);
    expect($live->type)->toBe('live_class');
});
