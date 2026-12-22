<?php

namespace App\Modules\Sms\Models;

use App\Enums\SmsTriggerType;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SmsTemplate extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $attributes = ['language' => 'bn', 'is_active' => true];

    protected $fillable = ['institute_id', 'name', 'trigger_type', 'body', 'language', 'is_active', 'is_system'];

    protected function casts(): array
    {
        return ['trigger_type' => SmsTriggerType::class, 'is_active' => 'boolean', 'is_system' => 'boolean'];
    }

    /** {{student_name}} জাতীয় placeholder বসিয়ে চূড়ান্ত SMS লেখা */
    public function render(array $placeholders): string
    {
        return SmsService::renderBody($this->body, $placeholders);
    }
}
