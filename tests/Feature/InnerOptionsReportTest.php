<?php

use App\Enums\PaymentMethod;
use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Fee\Models\PaymentAccount;
use App\Modules\Fee\Services\FeeService;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Services\SmsService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);
afterEach(fn () => TenantContext::clear());

function innerSetup(): array
{
    $batch = Batch::factory()->create();
    $institute = Institute::findOrFail($batch->institute_id);
    app(FeeService::class)->ensureDefaults($institute);
    app(SmsService::class)->ensureDefaults($institute);
    $account = PaymentAccount::withoutGlobalScopes()
        ->where('institute_id', $institute->id)->where('type', 'cash')->firstOrFail();
    $admission = app(AdmissionService::class)->admit(
        $institute, $batch,
        ['name_en' => 'Inner Student', 'father_name' => 'Father Name', 'mother_name' => 'Mother Name'],
        ['name' => 'Guardian', 'relation' => 'father', 'phone' => '01812345678'],
        ['monthly_fee_amount' => 1000],
    );
    $user = User::factory()->create(['institute_id' => $institute->id]);

    return [$institute, $batch, $account, $admission['student'], $user];
}

it('has the CoachingSheba inner-form columns', function () {
    foreach ([
        'students' => ['father_name', 'mother_name', 'nationality', 'birth_certificate_no', 'nid_number'],
        'guardians' => ['nid_number'],
        'homework_tasks' => ['attachment_path'],
        'teachers' => ['nid_number', 'blood_group', 'emergency_contact', 'photo_path', 'bank_account'],
        'staff' => ['name_bn', 'gender', 'date_of_birth', 'nid_number', 'blood_group', 'address', 'emergency_contact', 'photo_path'],
        'institutes' => ['website', 'eiin', 'established_year', 'principal_name', 'motto'],
        'exams' => ['venue'],
        'exam_papers' => ['start_time'],
        'notices' => ['send_sms'],
    ] as $table => $columns) {
        foreach ($columns as $column) {
            expect(Schema::hasColumn($table, $column))->toBeTrue("{$table}.{$column}");
        }
    }
});

it('downloads the accountant full report PDF', function () {
    [$institute, $batch, $account, $student, $user] = innerSetup();
    app(FeeService::class)->generateMonthlyInvoices($institute, now()->format('Y-m'), $batch);
    app(FeeService::class)->receivePayment($student, 600, $account, PaymentMethod::Cash, ['send_sms' => false]);

    $response = $this->actingAs($user)->get('/documents/accountant-report');

    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

it('downloads the payment report as PDF and Excel', function () {
    [$institute, $batch, $account, $student, $user] = innerSetup();
    app(FeeService::class)->generateMonthlyInvoices($institute, now()->format('Y-m'), $batch);
    app(FeeService::class)->receivePayment($student, 600, $account, PaymentMethod::Cash, ['send_sms' => false]);

    $pdf = $this->actingAs($user)->get('/documents/payment-report/pdf');
    $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr($pdf->getContent(), 0, 4))->toBe('%PDF');

    $excel = $this->actingAs($user)->get('/documents/payment-report/excel');
    $excel->assertOk();
    expect($excel->getContent())->toContain('Inner Student')->toContain('Payment Report');
});

it('blocks guests from accountant and payment reports', function () {
    $this->get('/documents/accountant-report')->assertRedirect();
    $this->get('/documents/payment-report/pdf')->assertRedirect();
    $this->get('/documents/payment-report/excel')->assertRedirect();
});
