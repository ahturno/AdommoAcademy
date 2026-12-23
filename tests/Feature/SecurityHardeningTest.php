<?php

use App\Models\User;
use App\Modules\Admission\Models\Student;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Fee\Models\PaymentAccount;
use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\Notice;
use App\Modules\Platform\Services\RbacService;
use App\Modules\Sms\Services\SmsService;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Optional two-step verification (MFA)
|--------------------------------------------------------------------------
*/

it('enables app MFA on the panel but does not require it', function () {
    $panel = Filament::getPanel('admin');

    expect($panel->hasMultiFactorAuthentication())->toBeTrue()
        ->and($panel->isMultiFactorAuthenticationRequired())->toBeFalse();

    $providers = array_values($panel->getMultiFactorAuthenticationProviders());
    expect($providers)->toHaveCount(1)
        ->and($providers[0])->toBeInstanceOf(AppAuthentication::class)
        ->and($providers[0]->isRecoverable())->toBeTrue();
});

it('lets a user without MFA log in exactly as before', function () {
    $user = User::factory()->create(['status' => 'active']);

    Livewire::test(Login::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect('/admin');

    expect(auth()->id())->toBe($user->id);
});

it('shows the authenticator setup on the profile page', function () {
    $user = User::factory()->create(['status' => 'active']);

    $this->actingAs($user)->get('/admin/profile')
        ->assertOk()
        ->assertSee('Authenticator app');
});

it('asks for the authenticator code when the user turned MFA on', function () {
    $user = User::factory()->create(['status' => 'active']);
    $provider = AppAuthentication::make()->recoverable();
    $user->saveAppAuthenticationSecret($provider->generateSecret());

    expect($provider->isEnabled($user->fresh()))->toBeTrue();

    $component = Livewire::test(Login::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate');

    // Password alone is not enough anymore: challenge pending, not logged in.
    $component->assertSet('userUndertakingMultiFactorAuthentication', fn ($value) => filled($value));
    expect(auth()->check())->toBeFalse();
});

it('stores the MFA secret and recovery codes encrypted', function () {
    $user = User::factory()->create();
    $provider = AppAuthentication::make()->recoverable();
    $secret = $provider->generateSecret();
    $codes = $provider->generateRecoveryCodes();

    $user->saveAppAuthenticationSecret($secret);
    $user->saveAppAuthenticationRecoveryCodes($codes);

    $raw = DB::table('users')->where('id', $user->id)->first();
    expect($raw->app_authentication_secret)->not->toBe($secret)
        ->and($raw->app_authentication_recovery_codes)->not->toContain($codes[0])
        ->and($user->fresh()->getAppAuthenticationSecret())->toBe($secret)
        ->and($user->fresh()->getAppAuthenticationRecoveryCodes())->toBe($codes)
        ->and($provider->verifyCode($provider->getCurrentCode($user->fresh()), $secret))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Password policy
|--------------------------------------------------------------------------
*/

it('requires at least 8 characters for passwords everywhere', function () {
    expect(Validator::make(['password' => 'short'], ['password' => [Password::default()]])->fails())->toBeTrue()
        ->and(Validator::make(['password' => 'long-enough'], ['password' => [Password::default()]])->passes())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Activity log coverage
|--------------------------------------------------------------------------
*/

it('records successful logins in the activity log', function () {
    $institute = Institute::factory()->create();
    $user = User::factory()->create(['institute_id' => $institute->id, 'status' => 'active']);

    auth()->login($user);

    $log = ActivityLog::where('action', 'Login')->sole();
    expect($log->institute_id)->toBe($institute->id)
        ->and($log->user_id)->toBe($user->id)
        ->and($log->description)->toContain($user->email);
});

it('records fee receives and cancellations under the right institute', function () {
    $institute = Institute::factory()->create();
    $other = Institute::factory()->create();
    $student = Student::factory()->create(['institute_id' => $institute->id]);

    $payment = FeePayment::create([
        'institute_id' => $institute->id,
        'student_id' => $student->id,
        'branch_id' => $student->branch_id,
        'payment_account_id' => PaymentAccount::factory()->create(['institute_id' => $institute->id, 'branch_id' => $student->branch_id])->id,
        'amount' => 1500,
        'paid_on' => now()->toDateString(),
        'receipt_number' => 'R-1001',
    ]);
    $payment->update(['cancelled_at' => now(), 'cancellation_reason' => 'Wrong amount', 'status' => 'cancelled']);

    $received = ActivityLog::where('action', 'Fee Received')->sole();
    expect($received->institute_id)->toBe($institute->id)
        ->and($received->description)->toContain('1,500.00')
        ->and($received->description)->toContain($student->student_code);
    expect(ActivityLog::where('action', 'Fee Payment Cancelled')->sole()->institute_id)->toBe($institute->id);
    // Tenant isolation: nothing leaked into the other institute.
    expect(ActivityLog::where('institute_id', $other->id)->whereIn('action', ['Fee Received', 'Fee Payment Cancelled'])->count())->toBe(0);
});

it('records student deactivation and deletion', function () {
    $student = Student::factory()->create();

    $student->update(['status' => 'deactivated', 'deactivated_at' => now(), 'deactivation_reason' => 'Left the area']);
    $student->delete();

    expect(ActivityLog::where('action', 'Student Deactivated')->sole()->institute_id)->toBe($student->institute_id)
        ->and(ActivityLog::where('action', 'Student Deleted')->sole()->description)->toContain($student->student_code);
});

it('records notice creation, publishing and SMS dispatch', function () {
    $institute = Institute::factory()->create();

    $notice = Notice::create([
        'institute_id' => $institute->id,
        'title' => 'Class closed tomorrow',
        'body' => 'Due to rain.',
        'audience' => 'guardians',
        'status' => 'draft',
    ]);
    $notice->update(['status' => 'published', 'published_at' => now()]);
    $notice->update(['sms_dispatched_at' => now(), 'sms_queued_count' => 42]);

    expect(ActivityLog::where('action', 'Notice Created')->sole()->institute_id)->toBe($institute->id)
        ->and(ActivityLog::where('action', 'Notice Published')->exists())->toBeTrue()
        ->and(ActivityLog::where('action', 'Notice SMS Sent')->sole()->description)->toContain('42 SMS');
});

it('records bulk SMS sends', function () {
    $institute = Institute::factory()->create();
    $sms = app(SmsService::class);
    $sms->ensureDefaults($institute);
    $sms->adjustCredits($institute, 100, notes: 'test balance');

    $sms->sendBulk($institute, [['phone' => '01700000000', 'name' => 'Guardian']], 'Hello guardian.', ['title' => 'Holiday SMS']);

    $log = ActivityLog::where('action', 'SMS Sent')->sole();
    expect($log->institute_id)->toBe($institute->id)
        ->and($log->description)->toContain('Holiday SMS')
        ->and($log->description)->toContain('1 SMS queued');
});

it('records user creation, password change and role assignment without leaking secrets', function () {
    $institute = Institute::factory()->create();
    $user = User::factory()->create(['institute_id' => $institute->id]);

    expect(ActivityLog::where('action', 'User Created')->where('institute_id', $institute->id)->exists())->toBeTrue();

    $user->update(['password' => 'a-brand-new-password']);
    $updated = ActivityLog::where('action', 'User Updated')->latest('id')->first();
    expect($updated->description)->toContain('password changed')
        ->and($updated->description)->not->toContain('a-brand-new-password');

    app(RbacService::class)->assignRole($user, 'accountant', $institute);
    $assigned = ActivityLog::where('action', 'Role Assigned')->sole();
    expect($assigned->institute_id)->toBe($institute->id)
        ->and($assigned->description)->toContain('accountant');
});

it('records institute profile changes with the changed field names', function () {
    $institute = Institute::factory()->create();
    $institute->update(['name' => 'Renamed Academy']);

    $log = ActivityLog::where('action', 'Institute Profile Updated')->sole();
    expect($log->institute_id)->toBe($institute->id)
        ->and($log->description)->toContain('name');
});

it('records MFA being turned on for a user', function () {
    $user = User::factory()->create();
    $user->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());

    $log = ActivityLog::where('action', 'User Updated')->latest('id')->first();
    expect($log->description)->toContain('two-step verification turned on');
});
