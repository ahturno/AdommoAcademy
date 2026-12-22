<?php

namespace App\Modules\Fee\Models;

use App\Enums\FeePaymentStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToInstitute;
use App\Models\User;
use App\Modules\Academic\Models\Branch;
use App\Modules\Admission\Models\Student;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeePayment extends Model
{
    use BelongsToInstitute, HasFactory, HasUuids, SoftDeletes;

    protected $attributes = ['method' => 'cash', 'status' => 'completed'];

    protected $fillable = ['institute_id', 'student_id', 'branch_id', 'payment_account_id', 'receipt_number', 'amount', 'method', 'transaction_reference', 'paid_on', 'status', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'received_by', 'notes', 'receipt_pdf_path'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_on' => 'date', 'cancelled_at' => 'datetime', 'method' => PaymentMethod::class, 'status' => FeePaymentStatus::class];
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentAccount::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
