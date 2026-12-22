<?php

namespace App\Modules\Sms\Models;

use App\Enums\SmsMessageStatus;
use App\Enums\SmsTriggerType;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Admission\Models\Guardian;
use App\Modules\Admission\Models\Student;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsMessage extends Model
{
    use BelongsToInstitute, HasFactory;

    protected $attributes = ['status' => 'queued', 'trigger_type' => 'manual', 'recipient_type' => 'guardian'];

    protected $fillable = ['institute_id', 'sms_campaign_id', 'sms_template_id', 'trigger_type', 'recipient_name', 'recipient_phone', 'recipient_type', 'student_id', 'guardian_id', 'message_body', 'character_count', 'segment_count', 'credits_charged', 'provider_key', 'provider_message_id', 'status', 'failure_reason', 'queued_at', 'sent_at', 'delivered_at', 'related_type', 'related_id'];

    protected function casts(): array
    {
        return ['trigger_type' => SmsTriggerType::class, 'status' => SmsMessageStatus::class, 'character_count' => 'integer', 'segment_count' => 'integer', 'credits_charged' => 'integer', 'queued_at' => 'datetime', 'sent_at' => 'datetime', 'delivered_at' => 'datetime'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(SmsCampaign::class, 'sms_campaign_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(SmsTemplate::class, 'sms_template_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }
}
