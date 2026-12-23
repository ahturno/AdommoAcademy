<?php

use App\Filament\Pages\ReceiveMoneyPage;
use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Fee\Models\PaymentAccount;
use App\Modules\Fee\Services\FeeService;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Services\SmsService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
afterEach(fn () => TenantContext::clear());

function receiveSetup(): array
{
    $batch = Batch::factory()->create();
    $institute = Institute::findOrFail($batch->institute_id);
    app(FeeService::class)->ensureDefaults($institute);
    app(SmsService::class)->ensureDefaults($institute);
    app(SmsService::class)->adjustCredits($institute, 100, notes: 'test');
    $account = PaymentAccount::withoutGlobalScopes()
        ->where('institute_id', $institute->id)->where('type', 'cash')->firstOrFail();
    $admission = app(AdmissionService::class)->admit(
        $institute, $batch,
        ['name_en' => 'Receive Student', 'father_name' => 'Father'],
        ['name' => 'Guardian', 'relation' => 'father', 'phone' => '01812345678'],
        ['monthly_fee_amount' => 1000],
    );
    app(FeeService::class)->generateMonthlyInvoices($institute, now()->format('Y-m'), $batch);
    $user = User::factory()->create(['institute_id' => $institute->id]);

    return [$institute, $batch, $account, $admission['student'], $user];
}

it('receives money through the simple page and offers receipt download/print', function () {
    [$institute, $batch, $account, $student, $user] = receiveSetup();
    $this->actingAs($user);
    TenantContext::set($institute->id);

    $page = new ReceiveMoneyPage;
    $page->mount();
    $page->form->fill([
        'student_id' => $student->id,
        'amount' => 1000,
        'method' => 'cash',
        'payment_account_id' => $account->id,
        'paid_on' => now()->toDateString(),
        'send_sms' => true,
    ]);
    $page->submit();

    $payment = FeePayment::withoutGlobalScopes()->firstOrFail();
    expect($page->lastPaymentId)->toBe($payment->id)
        ->and($page->downloadLinks())->toHaveCount(2)
        ->and(collect($page->downloadLinks())->values()->implode(' '))->toContain('print=1');
});

it('prints receipt and filled admission form as inline PDF, download as attachment', function () {
    [$institute, $batch, $account, $student, $user] = receiveSetup();
    $result = app(FeeService::class)->receivePayment(
        $student, 1000, $account, \App\Enums\PaymentMethod::Cash, ['send_sms' => false]);
    $payment = $result['payment'];

    $print = $this->actingAs($user)->get('/documents/fee-receipt/'.$payment->id.'?print=1');
    $print->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($print->headers->get('content-disposition'))->toContain('inline')
        ->and(substr($print->getContent(), 0, 4))->toBe('%PDF');

    $download = $this->actingAs($user)->get('/documents/fee-receipt/'.$payment->id);
    expect($download->headers->get('content-disposition'))->toContain('attachment');

    $admission = $this->actingAs($user)->get('/documents/student-admission/'.$student->id.'?print=1');
    $admission->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($admission->headers->get('content-disposition'))->toContain('inline')
        ->and(substr($admission->getContent(), 0, 4))->toBe('%PDF');

    // Another institute's student is not printable.
    $otherBatch = Batch::factory()->create();
    $other = Institute::findOrFail($otherBatch->institute_id);
    $otherAdmission = app(AdmissionService::class)->admit(
        $other, $otherBatch, ['name_en' => 'Other Student'],
        ['name' => 'G', 'relation' => 'father', 'phone' => '01999999999'],
        ['monthly_fee_amount' => 500]);
    $this->actingAs($user)->get('/documents/student-admission/'.$otherAdmission['student']->id)
        ->assertNotFound();
});

it('shows Quick Actions in the sidebar navigation', function () {
    [$institute, $batch, $account, $student, $user] = receiveSetup();

    $response = $this->actingAs($user)->get('/admin');
    $response->assertOk();
    foreach (['Quick Actions', 'New Admission', 'Receive Money', 'Mark Attendance', 'Send SMS', 'Add Notice'] as $label) {
        $response->assertSee($label);
    }
});
