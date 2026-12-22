<?php

namespace App\Modules\Sms\Models;

use App\Enums\PaymentMethod;
use App\Enums\SmsWalletTransactionStatus;
use App\Enums\SmsWalletTransactionType;
use App\Models\Concerns\BelongsToInstitute;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsWalletTransaction extends Model
{
    use BelongsToInstitute, HasFactory;

    protected $attributes = ['status' => 'completed'];

    protected $fillable = ['institute_id', 'sms_wallet_id', 'type', 'credits', 'balance_after', 'amount_paid', 'payment_method', 'transaction_reference', 'status', 'approved_by', 'related_sms_message_id', 'notes'];

    protected function casts(): array
    {
        return ['type' => SmsWalletTransactionType::class, 'status' => SmsWalletTransactionStatus::class, 'payment_method' => PaymentMethod::class, 'credits' => 'integer', 'balance_after' => 'integer', 'amount_paid' => 'decimal:2'];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(SmsWallet::class, 'sms_wallet_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function relatedMessage(): BelongsTo
    {
        return $this->belongsTo(SmsMessage::class, 'related_sms_message_id');
    }
}
