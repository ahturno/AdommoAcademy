<?php

namespace App\Providers;

use App\Modules\Sms\Contracts\SmsGatewayInterface;
use App\Modules\Sms\Gateways\BulkSmsBdGateway;
use App\Modules\Sms\Gateways\LogSmsGateway;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\ServiceProvider;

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
    }
}
