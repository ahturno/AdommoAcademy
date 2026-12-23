<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Admission\Models\Student;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\Notice;
use App\Modules\Platform\Models\Role;
use App\Modules\Platform\Observers\AuditObserver;
use App\Modules\Sms\Contracts\SmsGatewayInterface;
use App\Modules\Sms\Gateways\BulkSmsBdGateway;
use App\Modules\Sms\Gateways\LogSmsGateway;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // SMS gateway adapter (ERD D16): default log mode — আসল SMS যায় না।
        // Paid gateway চালু হলে config/sms.php-তে driver বদলালেই হবে।
        $this->app->bind(SmsGatewayInterface::class, fn () => match (config('sms.driver')) {
            'bulksmsbd' => new BulkSmsBdGateway,
            default => new LogSmsGateway,
        });
    }

    public function boot(): void
    {
        // Module model গুলো App\Modules\...\Models-এ থাকে; factory সব
        // Database\Factories-এ এক জায়গায় রাখা হয়।
        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'Database\\Factories\\'.class_basename($modelName).'Factory'
        );

        // Password policy: every password set anywhere (profile page,
        // change-password page, future user creation) needs 8+ characters.
        Password::defaults(fn () => Password::min(8));

        // Security audit trail (Activity Logs page): fee receive/cancel,
        // student deactivate/delete, notice publish/SMS, user/role changes,
        // institute profile changes.
        foreach ([FeePayment::class, Student::class, Notice::class, User::class, Role::class, Institute::class] as $model) {
            $model::observe(AuditObserver::class);
        }

        // Successful logins go to the same audit trail, with the IP.
        Event::listen(Login::class, function (Login $event): void {
            $user = $event->user;
            if (! $user instanceof User) {
                return;
            }

            ActivityLog::create([
                'institute_id' => $user->institute_id,
                'user_id' => $user->id,
                'action' => 'Login',
                'description' => $user->name.' ('.($user->email ?: $user->username).')'
                    .(request()?->ip() ? ' from '.request()->ip() : ''),
            ]);
        });
    }
}
