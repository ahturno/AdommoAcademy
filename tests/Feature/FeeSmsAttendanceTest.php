<?php

use App\Enums\AttendanceStatus;
use App\Enums\FeeInvoiceStatus;
use App\Enums\FeePaymentStatus;
use App\Enums\PaymentMethod;
use App\Enums\SmsMessageStatus;
use App\Enums\SmsTriggerType;
use App\Enums\SmsWalletTransactionStatus;
use App\Filament\Pages\BulkSmsPage;
use App\Filament\Pages\MarkAttendancePage;
use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Fee\Models\AccountTransaction;
use App\Modules\Fee\Models\FeeCategory;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Fee\Models\FeeStructure;
use App\Modules\Fee\Models\PaymentAccount;
use App\Modules\Fee\Services\FeeService;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Contracts\SmsGatewayInterface;
use App\Modules\Sms\Exceptions\InsufficientSmsBalanceException;
use App\Modules\Sms\Gateways\BulkSmsBdGateway;
use App\Modules\Sms\Gateways\LogSmsGateway;
use App\Modules\Sms\Models\SmsCampaign;
use App\Modules\Sms\Models\SmsMessage;
use App\Modules\Sms\Models\SmsTemplate;
use App\Modules\Sms\Models\SmsWallet;
use App\Modules\Sms\Models\SmsWalletTransaction;
use App\Modules\Sms\Services\SmsService;
use App\Support\TenantContext;
use Database\Seeders\AdommoAcademySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

afterEach(fn () => TenantContext::clear());

/** Batch + institute + fee/sms defaults তৈরি করে ফেরত দেয় */
function cm2Setup(): array
{
    $batch = Batch::factory()->create();
    $institute = Institute::findOrFail($batch->institute_id);
    app(FeeService::class)->ensureDefaults($institute);
    app(SmsService::class)->ensureDefaults($institute);
    $account = PaymentAccount::withoutGlobalScopes()
        ->where('institute_id', $institute->id)->where('type', 'cash')->firstOrFail();

    return [$institute, $batch, $account];
}

function cm2Admit(Institute $institute, Batch $batch, string $name, array $options = [], ?string $guardianPhone = null): array
{
    return app(AdmissionService::class)->admit(
        $institute,
        $batch,
        ['name_en' => $name],
        ['name' => 'Guardian of '.$name, 'relation' => 'father', 'phone' => $guardianPhone ?? '018'.random_int(10000000, 99999999)],
        $options,
    );
}

function cm2FundSms(Institute $institute, int $credits): void
{
    app(SmsService::class)->adjustCredits($institute, $credits, notes: 'test balance');
}

// --------------------------------------------------------------------- fee

it('generates monthly invoices with enrollment fee, discount percent and fee structure fallback, without duplicates', function () {
    [$institute, $batch] = cm2Setup();
    cm2Admit($institute, $batch, 'Override Fee', ['monthly_fee_amount' => 1000, 'discount_percent' => 10]);
    cm2Admit($institute, $batch, 'Structure Fee'); // enrollment fee নেই -> structure থেকে
    cm2Admit($institute, $batch, 'No Fee Student', [], null);
    // তৃতীয়জনের জন্য structure প্রযোজ্য হতো, তাই তাকে অন্য batch-এ সরিয়ে নয় —
    // structure class-ভিত্তিক; No Fee যাচাই আলাদা test-এ। এখানে structure বসাই:
    $category = app(FeeService::class)->monthlyTuitionCategory($institute);
    FeeStructure::create([
        'institute_id' => $institute->id,
        'fee_category_id' => $category->id,
        'academic_class_id' => $batch->academic_class_id,
        'amount' => 800,
        'billing_cycle' => 'monthly',
        'effective_from' => '2027-01-01',
        'status' => 'active',
    ]);

    $result = app(FeeService::class)->generateMonthlyInvoices($institute, '2027-01', $batch);

    expect($result['created'])->toBe(3)
        ->and(FeeInvoice::count())->toBe(3);

    $override = FeeInvoice::whereHas('student', fn ($q) => $q->where('name_en', 'Override Fee'))->firstOrFail();
    expect((float) $override->subtotal)->toBe(1000.0)
        ->and((float) $override->discount_amount)->toBe(100.0) // 10% ছাড়
        ->and((float) $override->total_amount)->toBe(900.0)
        ->and((float) $override->due_amount)->toBe(900.0)
        ->and($override->status)->toBe(FeeInvoiceStatus::Unpaid)
        ->and($override->billing_month)->toBe('2027-01')
        ->and($override->due_date->toDateString())->toBe('2027-01-10')
        ->and($override->invoice_number)->toMatch('/^INV-\d{4}-0001$/')
        ->and($override->items()->count())->toBe(1);

    $structure = FeeInvoice::whereHas('student', fn ($q) => $q->where('name_en', 'Structure Fee'))->firstOrFail();
    expect((float) $structure->total_amount)->toBe(800.0);

    // আবার চালালে duplicate নয়
    $again = app(FeeService::class)->generateMonthlyInvoices($institute, '2027-01', $batch);
    expect($again['created'])->toBe(0)
        ->and($again['skipped'])->toBe(3)
        ->and(FeeInvoice::count())->toBe(3);
});

it('warns and skips students whose monthly fee is not set anywhere', function () {
    [$institute, $batch] = cm2Setup();
    cm2Admit($institute, $batch, 'Fee Not Set');

    $result = app(FeeService::class)->generateMonthlyInvoices($institute, '2027-02', $batch);

    expect($result['created'])->toBe(0)
        ->and($result['skipped'])->toBe(1)
        ->and($result['warnings'])->not->toBeEmpty()
        ->and($result['warnings'][0])->toContain('monthly fee is not set');
});

it('receives partial payment with receipt number, allocation, ledger and receipt SMS queue', function () {
    [$institute, $batch, $account] = cm2Setup();
    cm2FundSms($institute, 10);
    $admitted = cm2Admit($institute, $batch, 'Partial Payer', ['monthly_fee_amount' => 1000, 'discount_percent' => 10]);
    app(FeeService::class)->generateMonthlyInvoices($institute, '2027-01', $batch);
    $invoice = FeeInvoice::firstOrFail();

    $result = app(FeeService::class)->receivePayment($admitted['student'], 400, $account, PaymentMethod::Bkash, [
        'transaction_reference' => 'TRX123',
    ]);
    $payment = $result['payment'];

    $invoice->refresh();
    expect($payment->receipt_number)->toMatch('/^RCP-\d{4}-0001$/')
        ->and($payment->status)->toBe(FeePaymentStatus::Completed)
        ->and((float) $payment->allocations()->sum('allocated_amount'))->toBe(400.0)
        ->and($invoice->status)->toBe(FeeInvoiceStatus::PartiallyPaid)
        ->and((float) $invoice->paid_amount)->toBe(400.0)
        ->and((float) $invoice->due_amount)->toBe(500.0)
        ->and((float) $account->refresh()->current_balance)->toBe(400.0);

    $ledger = AccountTransaction::firstOrFail();
    expect($ledger->direction->value)->toBe('in')
        ->and((float) $ledger->amount)->toBe(400.0)
        ->and((float) $ledger->balance_after)->toBe(400.0)
        ->and($ledger->source_type)->toBe('fee_payment');

    // রসিদ SMS guardian-এর কাছে queue (log mode, আসল SMS যায়নি)
    expect($result['sms_queued'])->toBe(1);
    $sms = SmsMessage::firstOrFail();
    expect($sms->trigger_type)->toBe(SmsTriggerType::FeeReceipt)
        ->and($sms->status)->toBe(SmsMessageStatus::Queued)
        ->and($sms->recipient_phone)->toBe($admitted['guardian']->phone)
        ->and($sms->message_body)->toContain($payment->receipt_number)
        ->and($sms->message_body)->toContain('500'); // বাকি বকেয়া

    // বাকি টাকা দিলে পুরো পরিশোধিত
    app(FeeService::class)->receivePayment($admitted['student'], 500, $account);
    $invoice->refresh();
    expect($invoice->status)->toBe(FeeInvoiceStatus::Paid)
        ->and((float) $invoice->due_amount)->toBe(0.0)
        ->and(app(FeeService::class)->studentDueTotal($admitted['student']))->toBe(0.0)
        ->and((float) $account->refresh()->current_balance)->toBe(900.0);
});

it('allocates one payment across oldest invoices first (FIFO)', function () {
    [$institute, $batch, $account] = cm2Setup();
    $admitted = cm2Admit($institute, $batch, 'Two Months', ['monthly_fee_amount' => 900]);
    $fee = app(FeeService::class);
    $fee->generateMonthlyInvoices($institute, '2027-01', $batch);
    $fee->generateMonthlyInvoices($institute, '2027-02', $batch);

    $result = $fee->receivePayment($admitted['student'], 1000, $account, options: ['send_sms' => false]);

    $jan = FeeInvoice::where('billing_month', '2027-01')->firstOrFail();
    $feb = FeeInvoice::where('billing_month', '2027-02')->firstOrFail();
    expect($result['payment']->allocations()->count())->toBe(2)
        ->and($jan->status)->toBe(FeeInvoiceStatus::Paid)
        ->and($feb->status)->toBe(FeeInvoiceStatus::PartiallyPaid)
        ->and((float) $feb->due_amount)->toBe(800.0);
});

it('blocks payment larger than total due and payment without any due', function () {
    [$institute, $batch, $account] = cm2Setup();
    $admitted = cm2Admit($institute, $batch, 'Over Payer', ['monthly_fee_amount' => 500]);
    $fee = app(FeeService::class);

    expect(fn () => $fee->receivePayment($admitted['student'], 100, $account))
        ->toThrow(DomainException::class, 'has no outstanding dues');

    $fee->generateMonthlyInvoices($institute, '2027-01', $batch);
    expect(fn () => $fee->receivePayment($admitted['student'], 501, $account))
        ->toThrow(DomainException::class, 'cannot exceed total dues')
        ->and(FeePayment::count())->toBe(0);
});

it('cancelling a payment restores due and writes a reversal ledger row', function () {
    [$institute, $batch, $account] = cm2Setup();
    $admitted = cm2Admit($institute, $batch, 'Cancel Payer', ['monthly_fee_amount' => 700]);
    $fee = app(FeeService::class);
    $fee->generateMonthlyInvoices($institute, '2027-01', $batch);
    $payment = $fee->receivePayment($admitted['student'], 700, $account, options: ['send_sms' => false])['payment'];
    expect(FeeInvoice::firstOrFail()->status)->toBe(FeeInvoiceStatus::Paid);

    $fee->cancelPayment($payment, 'ভুল এন্ট্রি');

    $invoice = FeeInvoice::firstOrFail();
    expect($payment->refresh()->status)->toBe(FeePaymentStatus::Cancelled)
        ->and($invoice->status)->toBe(FeeInvoiceStatus::Unpaid)
        ->and((float) $invoice->due_amount)->toBe(700.0)
        ->and((float) $account->refresh()->current_balance)->toBe(0.0)
        ->and(AccountTransaction::count())->toBe(2)
        ->and(AccountTransaction::latest('id')->first()->direction->value)->toBe('out')
        ->and(AccountTransaction::latest('id')->first()->source_type)->toBe('fee_payment_reversal');

    expect(fn () => $fee->cancelPayment($payment))->toThrow(DomainException::class);
});

it('applies discount and full waiver, and lists dues', function () {
    [$institute, $batch] = cm2Setup();
    $a = cm2Admit($institute, $batch, 'Due A', ['monthly_fee_amount' => 1000]);
    cm2Admit($institute, $batch, 'Due B', ['monthly_fee_amount' => 600]);
    $fee = app(FeeService::class);
    $fee->generateMonthlyInvoices($institute, '2027-01', $batch);

    expect($fee->dueList($institute))->toHaveCount(2)
        ->and($fee->studentDueTotal($a['student']))->toBe(1000.0);

    $invoiceA = FeeInvoice::where('student_id', $a['student']->id)->firstOrFail();
    $fee->applyDiscount($invoiceA, 300, 'ভাইবোন ছাড়');
    $invoiceA->refresh();
    expect((float) $invoiceA->total_amount)->toBe(700.0)
        ->and((float) $invoiceA->due_amount)->toBe(700.0)
        ->and($invoiceA->status)->toBe(FeeInvoiceStatus::Unpaid)
        ->and($invoiceA->notes)->toContain('ভাইবোন ছাড়');

    expect(fn () => $fee->applyDiscount($invoiceA, 701))->toThrow(DomainException::class);

    $fee->waiveInvoice($invoiceA, 'আর্থিক অসচ্ছলতা');
    $invoiceA->refresh();
    expect($invoiceA->status)->toBe(FeeInvoiceStatus::Waived)
        ->and((float) $invoiceA->due_amount)->toBe(0.0)
        ->and($fee->dueList($institute))->toHaveCount(1);
});

// --------------------------------------------------------------------- sms

it('seeds Bangla SMS templates and wallet idempotently', function () {
    $this->seed(AdommoAcademySeeder::class);
    $this->seed(AdommoAcademySeeder::class);

    $institute = Institute::where('slug', 'adommo-academy')->firstOrFail();
    expect(SmsWallet::where('institute_id', $institute->id)->count())->toBe(1)
        ->and(SmsTemplate::where('institute_id', $institute->id)->where('is_system', true)->count())->toBe(5)
        ->and(FeeCategory::where('institute_id', $institute->id)->count())->toBe(5)
        ->and(PaymentAccount::where('institute_id', $institute->id)->where('type', 'cash')->count())->toBe(1);

    foreach (['absent', 'result', 'fee_due', 'fee_receipt', 'welcome'] as $trigger) {
        $template = SmsTemplate::where('institute_id', $institute->id)->where('trigger_type', $trigger)->first();
        expect($template)->not->toBeNull()
            ->and($template->body)->toContain('আসসালামু আলাইকুম');
    }
});

it('keeps wallet ledger correct through pending approval, usage and rejection', function () {
    [$institute] = cm2Setup();
    $sms = app(SmsService::class);
    $wallet = $sms->ensureWallet($institute);
    expect($wallet->balance_credits)->toBe(0);

    // অনুরোধ: pending, balance বাড়ে না
    $request = $sms->requestBalanceAdd($institute, 100, 50, PaymentMethod::Bkash, 'TRX999');
    expect($request->status)->toBe(SmsWalletTransactionStatus::Pending)
        ->and($wallet->refresh()->balance_credits)->toBe(0);

    // অনুমোদন: balance + ledger balance_after
    $sms->approveBalanceAdd($request);
    $wallet->refresh();
    expect($request->refresh()->status)->toBe(SmsWalletTransactionStatus::Completed)
        ->and($request->balance_after)->toBe(100)
        ->and($wallet->balance_credits)->toBe(100)
        ->and($wallet->total_purchased_credits)->toBe(100);

    expect(fn () => $sms->approveBalanceAdd($request))->toThrow(DomainException::class);

    // SMS queue: usage ledger-এ negative credit
    $message = $sms->queueMessage($institute, '01711111111', 'আসসালামু আলাইকুম', SmsTriggerType::Manual);
    $wallet->refresh();
    $usage = SmsWalletTransaction::where('type', 'usage')->firstOrFail();
    expect($message->status)->toBe(SmsMessageStatus::Queued)
        ->and($message->credits_charged)->toBe(1)
        ->and($wallet->balance_credits)->toBe(99)
        ->and($wallet->total_used_credits)->toBe(1)
        ->and($usage->credits)->toBe(-1)
        ->and($usage->balance_after)->toBe(99)
        ->and($usage->related_sms_message_id)->toBe($message->id);

    // প্রত্যাখ্যান: balance অপরিবর্তিত
    $second = $sms->requestBalanceAdd($institute, 50);
    $sms->rejectBalanceAdd($second, reason: 'টাকা পাওয়া যায়নি');
    expect($second->refresh()->status)->toBe(SmsWalletTransactionStatus::Failed)
        ->and($wallet->refresh()->balance_credits)->toBe(99);
});

it('counts Bangla SMS segments and blocks queue when balance is insufficient', function () {
    [$institute] = cm2Setup();
    $sms = app(SmsService::class);

    expect(SmsService::segmentCount(str_repeat('অ', 70)))->toBe(1)
        ->and(SmsService::segmentCount(str_repeat('অ', 71)))->toBe(2)
        ->and(SmsService::segmentCount(str_repeat('a', 160)))->toBe(1)
        ->and(SmsService::segmentCount(str_repeat('a', 161)))->toBe(2);

    // balance 0: queue হবে না
    expect(fn () => $sms->queueMessage($institute, '01711111111', 'হ্যালো'))
        ->toThrow(InsufficientSmsBalanceException::class)
        ->and(SmsMessage::count())->toBe(0);

    // 1 credit আছে, 2 segment-এর SMS যাবে না
    cm2FundSms($institute, 1);
    expect(fn () => $sms->queueMessage($institute, '01711111111', str_repeat('অ', 71)))
        ->toThrow(InsufficientSmsBalanceException::class)
        ->and(SmsMessage::count())->toBe(0)
        ->and($sms->ensureWallet($institute)->balance_credits)->toBe(1);
});

it('sends bulk SMS to batch guardians with dedupe and campaign totals', function () {
    [$institute, $batch] = cm2Setup();
    cm2FundSms($institute, 100);
    cm2Admit($institute, $batch, 'Bulk One', [], '01710000001');
    cm2Admit($institute, $batch, 'Bulk Two', [], '01710000002');
    // ভাইবোন: একই guardian — generic লেখায় duplicate যাবে না
    cm2Admit($institute, $batch, 'Sibling One', [], '01710000003');
    cm2Admit($institute, $batch, 'Sibling Two', [], '01710000003');

    $sms = app(SmsService::class);
    $recipients = $sms->guardianRecipientsForBatch($batch);
    expect($recipients)->toHaveCount(4);

    $result = $sms->sendBulk($institute, $recipients, 'আসসালামু আলাইকুম। আগামীকাল ক্লাস বন্ধ থাকবে। — {{institute_name}}', [
        'title' => 'ক্লাস বন্ধের নোটিশ',
        'audience_type' => 'batch',
        'audience_filter' => ['batch_id' => $batch->id],
    ]);

    expect($result['queued'])->toBe(3) // sibling guardian-এর কাছে একটাই
        ->and($result['skipped'])->toBe(1)
        ->and(SmsMessage::count())->toBe(3)
        ->and($result['campaign']->total_recipients)->toBe(3)
        ->and($result['campaign']->total_credits_used)->toBe($result['credits_used'])
        ->and(SmsCampaign::count())->toBe(1);

    // নামসহ লেখায় ভাইবোনের দুটোই যাবে (লেখা আলাদা)
    $named = $sms->sendBulk($institute, $recipients, '{{student_name}}-এর ক্লাস আগামীকাল বন্ধ।');
    expect($named['queued'])->toBe(4)
        ->and(SmsMessage::where('recipient_phone', '01710000003')->count())->toBe(3);
});

it('bulk SMS stops gracefully when balance runs out', function () {
    [$institute, $batch] = cm2Setup();
    cm2FundSms($institute, 1); // মাত্র 1 credit
    cm2Admit($institute, $batch, 'Low One', [], '01710000011');
    cm2Admit($institute, $batch, 'Low Two', [], '01710000012');

    $sms = app(SmsService::class);
    $result = $sms->sendBulk($institute, $sms->guardianRecipientsForBatch($batch), 'আসসালামু আলাইকুম। নোটিশ।');

    expect($result['queued'])->toBe(1)
        ->and($result['skipped'])->toBe(1)
        ->and($result['warnings'])->not->toBeEmpty();
});

it('log gateway keeps messages queued and never sends real SMS', function () {
    [$institute] = cm2Setup();
    cm2FundSms($institute, 10);
    $sms = app(SmsService::class);
    $message = $sms->queueMessage($institute, '01711111111', 'আসসালামু আলাইকুম');

    expect(app(SmsGatewayInterface::class))->toBeInstanceOf(LogSmsGateway::class);

    $result = $sms->processQueued($institute);
    $message->refresh();
    expect($result)->toMatchArray(['processed' => 1, 'sent' => 0, 'failed' => 0, 'logged' => 1])
        ->and($message->status)->toBe(SmsMessageStatus::Queued) // আসল SMS যায়নি
        ->and($message->provider_key)->toBe('log')
        ->and($message->sent_at)->toBeNull();

    // আবার process করলে একই message আবার log হয় না
    expect($sms->processQueued($institute)['processed'])->toBe(0);

    // BulkSMSBD adapter configure ছাড়া স্পষ্ট error — ভুল করে খরচ হবে না
    expect(fn () => (new BulkSmsBdGateway)->send($message))->toThrow(DomainException::class, 'is not configured');
});

// -------------------------------------------------------------- attendance

it('marks attendance and queues absent SMS to guardian only once', function () {
    [$institute, $batch] = cm2Setup();
    cm2FundSms($institute, 10);
    $present = cm2Admit($institute, $batch, 'Present Student');
    $absent = cm2Admit($institute, $batch, 'Absent Student', [], '01710000021');
    $late = cm2Admit($institute, $batch, 'Late Student');

    $service = app(AttendanceService::class);
    $result = $service->markAttendance($batch, '2027-01-05', [
        $present['student']->id => AttendanceStatus::Present,
        $absent['student']->id => AttendanceStatus::Absent,
        $late['student']->id => AttendanceStatus::Late,
    ]);

    expect($result['records'])->toHaveCount(3)
        ->and($result['sms_queued'])->toBe(1)
        ->and(SmsMessage::count())->toBe(1);

    $sms = SmsMessage::firstOrFail();
    expect($sms->trigger_type)->toBe(SmsTriggerType::Absent)
        ->and($sms->recipient_phone)->toBe('01710000021')
        ->and($sms->message_body)->toContain('Absent Student')
        ->and($sms->message_body)->toContain('অনুপস্থিত')
        ->and($sms->related_type)->toBe('attendance_record');

    $record = AttendanceRecord::where('student_id', $absent['student']->id)->firstOrFail();
    expect($record->absent_sms_sent_at)->not->toBeNull();

    // একই দিন আবার mark করলে duplicate session/SMS নয়
    $again = $service->markAttendance($batch, '2027-01-05', [
        $present['student']->id => AttendanceStatus::Present,
        $absent['student']->id => AttendanceStatus::Absent,
        $late['student']->id => AttendanceStatus::Present,
    ]);
    expect($again['session']->id)->toBe($result['session']->id)
        ->and($again['sms_queued'])->toBe(0)
        ->and(AttendanceSession::count())->toBe(1)
        ->and(SmsMessage::count())->toBe(1);

    $summary = $service->studentSummary($absent['student']);
    expect($summary)->toMatchArray(['total' => 1, 'absent' => 1, 'percent' => 0.0]);
});

it('attendance still saves with a warning when SMS balance is empty, and SMS can go later', function () {
    [$institute, $batch] = cm2Setup();
    $absent = cm2Admit($institute, $batch, 'No Balance Absent', [], '01710000031');
    $service = app(AttendanceService::class);

    $result = $service->markAttendance($batch, '2027-01-06', [
        $absent['student']->id => AttendanceStatus::Absent,
    ]);

    expect($result['sms_queued'])->toBe(0)
        ->and($result['warnings'])->not->toBeEmpty()
        ->and(AttendanceRecord::count())->toBe(1)
        ->and(AttendanceRecord::firstOrFail()->absent_sms_sent_at)->toBeNull();

    // balance যোগ করে আবার mark করলে SMS queue হবে
    cm2FundSms($institute, 5);
    $retry = $service->markAttendance($batch, '2027-01-06', [
        $absent['student']->id => AttendanceStatus::Absent,
    ]);
    expect($retry['sms_queued'])->toBe(1)
        ->and(SmsMessage::count())->toBe(1);
});

it('rejects attendance for students outside the batch', function () {
    [$institute, $batch] = cm2Setup();
    $otherBatch = Batch::factory()->create(['institute_id' => $institute->id]);
    $outsider = cm2Admit($institute, $otherBatch, 'Outsider');

    expect(fn () => app(AttendanceService::class)->markAttendance($batch, '2027-01-07', [
        $outsider['student']->id => AttendanceStatus::Present,
    ]))->toThrow(DomainException::class, 'not active students of this batch');
});

// ---------------------------------------------------------- tenant isolation

it('isolates fee, sms and attendance data per institute', function () {
    [$instituteA, $batchA, $accountA] = cm2Setup();
    [$instituteB, $batchB] = cm2Setup();
    cm2FundSms($instituteA, 10);
    cm2FundSms($instituteB, 10);

    $a = cm2Admit($instituteA, $batchA, 'Tenant A Student', ['monthly_fee_amount' => 500]);
    $b = cm2Admit($instituteB, $batchB, 'Tenant B Student', ['monthly_fee_amount' => 500]);
    $fee = app(FeeService::class);
    $fee->generateMonthlyInvoices($instituteA, '2027-01', $batchA);
    $fee->generateMonthlyInvoices($instituteB, '2027-01', $batchB);
    $fee->receivePayment($a['student'], 500, $accountA);
    app(AttendanceService::class)->markAttendance($batchA, '2027-01-05', [$a['student']->id => AttendanceStatus::Absent]);
    app(AttendanceService::class)->markAttendance($batchB, '2027-01-05', [$b['student']->id => AttendanceStatus::Absent]);

    TenantContext::set($instituteA->id);
    expect(FeeInvoice::count())->toBe(1)
        ->and(FeeInvoice::first()->student_id)->toBe($a['student']->id)
        ->and(FeePayment::count())->toBe(1)
        ->and(AccountTransaction::count())->toBe(1)
        ->and(SmsWallet::count())->toBe(1)
        ->and(SmsWallet::first()->institute_id)->toBe($instituteA->id)
        ->and(SmsMessage::count())->toBe(2) // fee receipt + absent, শুধু A-এর
        ->and(AttendanceSession::count())->toBe(1)
        ->and(AttendanceRecord::count())->toBe(1)
        ->and($fee->dueList($instituteA))->toHaveCount(0);
});

it('blocks cross-tenant fee, sms and attendance relations at the database level', function () {
    [$instituteA, $batchA] = cm2Setup();
    [$instituteB, $batchB] = cm2Setup();
    $a = cm2Admit($instituteA, $batchA, 'Cross A');
    $b = cm2Admit($instituteB, $batchB, 'Cross B');

    // A-এর invoice-এ B-এর student
    expect(fn () => FeeInvoice::create([
        'institute_id' => $instituteA->id,
        'student_id' => $b['student']->id,
        'branch_id' => $batchA->branch_id,
        'invoice_number' => 'INV-X-1',
        'issue_date' => '2027-01-01',
        'due_date' => '2027-01-10',
        'subtotal' => 100, 'total_amount' => 100, 'due_amount' => 100,
    ]))->toThrow(QueryException::class);

    // A-এর SMS log-এ B-এর guardian
    expect(fn () => SmsMessage::create([
        'institute_id' => $instituteA->id,
        'recipient_phone' => '01711111111',
        'guardian_id' => $b['guardian']->id,
        'message_body' => 'test',
    ]))->toThrow(QueryException::class);

    // A-এর attendance session-এ B-এর student
    $session = AttendanceSession::create([
        'institute_id' => $instituteA->id,
        'branch_id' => $batchA->branch_id,
        'batch_id' => $batchA->id,
        'attendance_date' => '2027-01-05',
    ]);
    expect(fn () => AttendanceRecord::create([
        'institute_id' => $instituteA->id,
        'attendance_session_id' => $session->id,
        'student_id' => $b['student']->id,
        'status' => 'present',
    ]))->toThrow(QueryException::class);

    // Service স্তরেও: A-এর student-এর invoice-এ B-এর fee category নয়
    $categoryB = FeeCategory::withoutGlobalScopes()->where('institute_id', $instituteB->id)->firstOrFail();
    expect(fn () => app(FeeService::class)->createInvoice($a['student'], [
        ['fee_category_id' => $categoryB->id, 'amount' => 100],
    ]))->toThrow(DomainException::class);
});

// ---------------------------------------------------------------- filament

it('loads fee, sms and attendance Filament pages for a logged-in user', function () {
    $this->seed(AdommoAcademySeeder::class);
    $user = User::factory()->create();

    foreach ([
        'fee-categories', 'fee-structures', 'payment-accounts', 'fee-invoices', 'fee-payments',
        'account-transactions', 'sms-templates', 'sms-wallets', 'sms-wallet-transactions',
        'sms-messages', 'sms-campaigns', 'attendance-sessions', 'bulk-sms', 'mark-attendance',
    ] as $slug) {
        $this->actingAs($user)->get("/admin/{$slug}")->assertOk();
    }

    foreach (['fee-categories', 'fee-structures', 'payment-accounts', 'fee-invoices', 'fee-payments', 'sms-templates'] as $slug) {
        $this->actingAs($user)->get("/admin/{$slug}/create")->assertOk();
    }
});

it('bulk SMS page queues messages through the Filament form', function () {
    [$institute, $batch] = cm2Setup();
    cm2FundSms($institute, 20);
    cm2Admit($institute, $batch, 'Page Bulk Student', [], '01710000041');
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(BulkSmsPage::class)
        ->fillForm([
            'institute_id' => $institute->id,
            'audience_type' => 'batch',
            'batch_id' => $batch->id,
            'title' => 'পেজ টেস্ট',
            'body' => 'আসসালামু আলাইকুম {{student_name}}',
        ])
        ->call('submit')
        ->assertHasNoFormErrors();

    expect(SmsMessage::count())->toBe(1)
        ->and(SmsMessage::firstOrFail()->recipient_phone)->toBe('01710000041')
        ->and(SmsCampaign::count())->toBe(1);
});

it('mark attendance page saves attendance and queues absent SMS', function () {
    [$institute, $batch] = cm2Setup();
    cm2FundSms($institute, 20);
    $present = cm2Admit($institute, $batch, 'Page Present');
    $absent = cm2Admit($institute, $batch, 'Page Absent', [], '01710000051');
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(MarkAttendancePage::class)
        ->fillForm([
            'batch_id' => $batch->id,
            'attendance_date' => '2027-01-08',
            'absent_student_ids' => [$absent['student']->id],
            'late_student_ids' => [],
            'send_absent_sms' => true,
        ])
        ->call('submit')
        ->assertHasNoFormErrors();

    expect(AttendanceSession::count())->toBe(1)
        ->and(AttendanceRecord::count())->toBe(2)
        ->and(AttendanceRecord::where('student_id', $present['student']->id)->firstOrFail()->status)
        ->toBe(AttendanceStatus::Present)
        ->and(SmsMessage::count())->toBe(1)
        ->and(SmsMessage::firstOrFail()->trigger_type)->toBe(SmsTriggerType::Absent);
});
