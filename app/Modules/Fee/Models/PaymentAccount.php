<?php

namespace App\Modules\Fee\Models;

use App\Enums\ActiveStatus;
use App\Enums\PaymentAccountType;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Academic\Models\Branch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentAccount extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $attributes = ['type' => 'cash', 'status' => 'active'];

    protected $fillable = ['institute_id', 'branch_id', 'name', 'type', 'account_number', 'opening_balance', 'current_balance', 'status'];

    protected function casts(): array
    {
        return ['type' => PaymentAccountType::class, 'status' => ActiveStatus::class, 'opening_balance' => 'decimal:2', 'current_balance' => 'decimal:2'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AccountTransaction::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }
}
