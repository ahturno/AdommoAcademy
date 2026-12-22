<?php

namespace Database\Factories;

use App\Modules\Fee\Models\PaymentAccount;
use App\Modules\Platform\Models\Institute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentAccount> */
class PaymentAccountFactory extends Factory
{
    protected $model = PaymentAccount::class;

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'name' => 'নগদ ক্যাশ',
            'type' => 'cash',
            'opening_balance' => 0,
            'current_balance' => 0,
            'status' => 'active',
        ];
    }
}
