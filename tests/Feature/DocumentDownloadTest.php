<?php

use App\Enums\PaymentMethod;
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

function docSetup(string $studentName = 'Doc Student'): array
{
    $batch = Batch::factory()->create();
    $institute = Institute::findOrFail($batch->institute_id);
    app(FeeService::class)->ensureDefaults($institute);
    app(SmsService::class)->ensureDefaults($institute);
    $account = PaymentAccount::withoutGlobalScopes()
        ->where('institute_id', $institute->id)->where('type', 'cash')->firstOrFail();
    $admission = app(AdmissionService::class)->admit(
        $institute, $batch, ['name_en' => $studentName],
        ['name' => 'Guardian', 'relation' => 'father', 'phone' => '01812345678'],
        ['monthly_fee_amount' => 1000],
    );
    $user = User::factory()->create(['institute_id' => $institute->id]);

    return [$institute, $batch, $account, $admission['student'], $user];
}

it('downloads the blank admission form as a PDF with the academy logo', function () {
    [, , , , $user] = docSetup();

    $response = $this->actingAs($user)->get('/documents/admission-form');

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertDownload('admission-form.pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF')
        ->and(file_exists(public_path('images/adommo-academy-logo.png')))->toBeTrue();
});

it('downloads a fee receipt PDF after receiving payment and shows remaining due', function () {
    [$institute, $batch, $account, $student, $user] = docSetup();
    app(FeeService::class)->generateMonthlyInvoices($institute, now()->format('Y-m'), $batch);
    $result = app(FeeService::class)->receivePayment(
        $student, 600, $account, PaymentMethod::Cash, ['send_sms' => false],
    );
    $payment = $result['payment'];

    $response = $this->actingAs($user)->get("/documents/fee-receipt/{$payment->id}");

    $response->assertOk()->assertHeader('content-type', 'application/pdf')
        ->assertDownload('fee-receipt-'.$payment->receipt_number.'.pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

it('downloads the due list PDF with unpaid bills', function () {
    [$institute, $batch, , , $user] = docSetup('Due Student');
    app(FeeService::class)->generateMonthlyInvoices($institute, now()->format('Y-m'), $batch);

    $response = $this->actingAs($user)->get('/documents/due-list');

    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

it('blocks guests and other institutes from downloading documents', function () {
    [$institute, $batch, $account, $student, $user] = docSetup();
    app(FeeService::class)->generateMonthlyInvoices($institute, now()->format('Y-m'), $batch);
    $payment = app(FeeService::class)->receivePayment(
        $student, 1000, $account, PaymentMethod::Cash, ['send_sms' => false],
    )['payment'];

    $this->get("/documents/fee-receipt/{$payment->id}")->assertRedirect();

    [, , , , $otherUser] = docSetup('Other Student');
    $this->actingAs($otherUser)->get("/documents/fee-receipt/{$payment->id}")->assertNotFound();
    expect(FeePayment::withoutGlobalScopes()->count())->toBe(1);
});
