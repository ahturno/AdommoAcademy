<?php

namespace App\Modules\Sms\Models;

use App\Enums\SmsCampaignStatus;
use App\Models\Concerns\BelongsToInstitute;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SmsCampaign extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $attributes = ['status' => 'draft', 'audience_type' => 'batch'];

    protected $fillable = ['institute_id', 'title', 'message_body', 'audience_type', 'audience_filter', 'total_recipients', 'total_credits_used', 'status', 'scheduled_at', 'sent_at', 'created_by'];

    protected function casts(): array
    {
        return ['audience_filter' => 'array', 'total_recipients' => 'integer', 'total_credits_used' => 'integer', 'status' => SmsCampaignStatus::class, 'scheduled_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SmsMessage::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
