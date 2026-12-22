<?php

namespace App\Modules\Fee\Models;

use App\Enums\AccountTransactionDirection;
use App\Models\Concerns\BelongsToInstitute;
use App\Models\User;
use App\Modules\Academic\Models\Branch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountTransaction extends Model
{
    use BelongsToInstitute, HasFactory;

    protected $fillable = ['institute_id', 'payment_account_id', 'branch_id', 'direction', 'amount', 'balance_after', 'source_type', 'source_id', 'transaction_date', 'description', 'created_by'];

    protected function casts(): array
    {
        return ['direction' => AccountTransactionDirection::class, 'amount' => 'decimal:2', 'balance_after' => 'decimal:2', 'transaction_date' => 'date'];
    }

    /** Append-only ledger: updated_at নেই, row বদলানো/মোছা যাবে না (ERD 84) */
    public const UPDATED_AT = null;

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentAccount::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
