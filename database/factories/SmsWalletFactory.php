<?php

namespace Database\Factories;

use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Models\SmsWallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SmsWallet> */
class SmsWalletFactory extends Factory
{
    protected $model = SmsWallet::class;

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'balance_credits' => 0,
            'total_purchased_credits' => 0,
            'total_used_credits' => 0,
            'low_balance_threshold' => 50,
            'status' => 'active',
        ];
    }
}
