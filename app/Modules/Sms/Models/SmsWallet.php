<?php

namespace App\Modules\Sms\Models;

use App\Enums\SmsWalletStatus;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmsWallet extends Model
{
    use BelongsToInstitute, HasFactory;

    protected $attributes = ['status' => 'active', 'low_balance_threshold' => 50];

    protected $fillable = ['institute_id', 'balance_credits', 'total_purchased_credits', 'total_used_credits', 'low_balance_threshold', 'status'];

    protected function casts(): array
    {
        return ['balance_credits' => 'integer', 'total_purchased_credits' => 'integer', 'total_used_credits' => 'integer', 'low_balance_threshold' => 'integer', 'status' => SmsWalletStatus::class];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(SmsWalletTransaction::class);
    }

    public function isLowBalance(): bool
    {
        return $this->balance_credits <= $this->low_balance_threshold;
    }
}
