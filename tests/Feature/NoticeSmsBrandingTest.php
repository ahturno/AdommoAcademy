<?php

use App\Filament\Pages\QuestionBankPage;
use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Exam\Models\Question;
use App\Modules\Hr\Models\Teacher;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\Notice;
use App\Modules\Platform\Services\NoticeService;
use App\Modules\Sms\Models\SmsMessage;
use App\Modules\Sms\Services\SmsService;
use App\Support\TenantBranding;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);
afterEach(fn () => TenantContext::clear());

function noticeSetup(int $credits = 100): array
{
    $batch = Batch::factory()->create();
    $institute = Institute::findOrFail($batch->institute_id);
    app(SmsService::class)->ensureDefaults($institute);
    if ($credits > 0) {
        app(SmsService::class)->adjustCredits($institute, $credits, notes: 'test balance');
    }
    app(AdmissionService::class)->admit(
        $institute, $batch,
        ['name_en' => 'Notice Student'],
        ['name' => 'Guardian', 'relation' => 'father', 'phone' => '01812345678'],
        ['monthly_fee_amount' => 1000],
    );

    return [$institute, $batch];
}

it('has notice sms dispatch columns', function () {
    expect(Schema::hasColumn('notices', 'sms_dispatched_at'))->toBeTrue()
        ->and(Schema::hasColumn('notices', 'sms_queued_count'))->toBeTrue();
});

it('queues notice SMS once for guardians and stamps dispatch', function () {
    [$institute, $batch] = noticeSetup();
    $notice = Notice::create([
        'institute_id' => $institute->id, 'title' => 'Holiday', 'body' => 'Closed tomorrow.',
        'audience' => 'guardians', 'status' => 'published', 'published_at' => now(), 'send_sms' => true,
    ]);

    $result = app(NoticeService::class)->dispatchSms($notice);

    expect($result['dispatched'])->toBeTrue()
        ->and($result['queued'])->toBe(1)
        ->and($notice->fresh()->sms_dispatched_at)->not->toBeNull()
        ->and($notice->fresh()->sms_queued_count)->toBe(1);
    $message = SmsMessage::withoutGlobalScopes()->firstOrFail();
    expect($message->recipient_phone)->toBe('01812345678')
        ->and($message->trigger_type->value)->toBe('notice')
        ->and($message->related_id)->toBe($notice->id)
        ->and($message->message_body)->toContain('Holiday');

    // Second dispatch (e.g. after an edit) sends nothing again.
    $again = app(NoticeService::class)->dispatchSms($notice->fresh());
    expect($again['queued'])->toBe(0)
        ->and(SmsMessage::withoutGlobalScopes()->count())->toBe(1);
});

it('does not dispatch draft or sms-off notices, and retries when balance is empty', function () {
    [$institute] = noticeSetup(credits: 0);
    $draft = Notice::create([
        'institute_id' => $institute->id, 'title' => 'Draft', 'body' => 'x',
        'audience' => 'all', 'status' => 'draft', 'send_sms' => true,
    ]);
    expect(app(NoticeService::class)->dispatchSms($draft)['queued'])->toBe(0);

    $notice = Notice::create([
        'institute_id' => $institute->id, 'title' => 'Exam', 'body' => 'Friday.',
        'audience' => 'all', 'status' => 'published', 'published_at' => now(), 'send_sms' => true,
    ]);
    $result = app(NoticeService::class)->dispatchSms($notice);
    expect($result['queued'])->toBe(0)
        ->and($result['warnings'])->not->toBeEmpty()
        ->and($notice->fresh()->sms_dispatched_at)->toBeNull();

    app(SmsService::class)->adjustCredits($institute, 50, notes: 'top up');
    expect(app(NoticeService::class)->dispatchSms($notice->fresh())['queued'])->toBe(1);
});

it('queues notice SMS to teachers for teacher audience only', function () {
    [$institute] = noticeSetup();
    Teacher::create(['institute_id' => $institute->id, 'teacher_code' => 'T-001', 'name' => 'Teacher One', 'phone' => '01911111111']);
    $notice = Notice::create([
        'institute_id' => $institute->id, 'title' => 'Meeting', 'body' => 'At 4pm.',
        'audience' => 'teachers', 'status' => 'published', 'published_at' => now(), 'send_sms' => true,
    ]);

    $result = app(NoticeService::class)->dispatchSms($notice);

    expect($result['queued'])->toBe(1)
        ->and(SmsMessage::withoutGlobalScopes()->firstOrFail()->recipient_phone)->toBe('01911111111');
});

it('uses buyer institute name and logo for branding, Academy default otherwise', function () {
    [$institute] = noticeSetup();
    $user = User::factory()->create(['institute_id' => $institute->id]);
    $this->actingAs($user);
    TenantContext::set($institute->id);

    $institute->update(['name' => 'Buyer Coaching', 'logo_path' => 'institute-logos/buyer.png', 'primary_color' => '#123456']);
    expect(TenantBranding::name())->toBe('Buyer Coaching')
        ->and(TenantBranding::logoUrl())->toContain('storage/institute-logos/buyer.png')
        ->and(TenantBranding::primaryColor())->toBe('#123456');

    $institute->update(['logo_path' => null, 'primary_color' => 'not-a-color']);
    expect(TenantBranding::logoUrl())->toContain('images/adommo-academy-logo.png')
        ->and(TenantBranding::primaryColor())->toBe('#0D3F73');
});

it('deletes own question bank rows but not another institute rows', function () {
    [$institute] = noticeSetup();
    $other = Institute::factory()->create();
    $mine = Question::create(['institute_id' => $institute->id, 'type' => 'mcq', 'question' => 'Mine?']);
    $theirs = Question::create(['institute_id' => $other->id, 'type' => 'mcq', 'question' => 'Theirs?']);
    TenantContext::set($institute->id);

    $page = new QuestionBankPage;
    $page->deleteRecord($theirs->id);
    expect(Question::withoutGlobalScopes()->whereKey($theirs->id)->exists())->toBeTrue();

    $page->deleteRecord($mine->id);
    expect(Question::withoutGlobalScopes()->whereKey($mine->id)->whereNull('deleted_at')->exists())->toBeFalse();
});
