<?php

namespace Database\Factories;

use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Models\SmsTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SmsTemplate> */
class SmsTemplateFactory extends Factory
{
    protected $model = SmsTemplate::class;

    public function definition(): array
    {
        return [
            'institute_id' => Institute::factory(),
            'name' => 'Test template',
            'trigger_type' => 'manual',
            'body' => 'আসসালামু আলাইকুম {{student_name}}',
            'language' => 'bn',
            'is_active' => true,
            'is_system' => false,
        ];
    }
}
