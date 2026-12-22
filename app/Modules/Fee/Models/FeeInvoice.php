<?php

namespace App\Modules\Fee\Models;

use App\Enums\FeeInvoiceStatus;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Academic\Models\Branch;
use App\Modules\Admission\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeInvoice extends Model
{
    use BelongsToInstitute, HasFactory, HasUuids, SoftDeletes;

    protected $attributes = ['status' => 'unpaid', 'generated_by' => 'manual'];

    protected $fillable = ['institute_id', 'student_id', 'branch_id', 'invoice_number', 'billing_month', 'issue_date', 'due_date', 'subtotal', 'discount_amount', 'total_amount', 'paid_amount', 'due_amount', 'status', 'notes', 'generated_by'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'due_date' => 'date', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'total_amount' => 'decimal:2', 'paid_amount' => 'decimal:2', 'due_amount' => 'decimal:2', 'status' => FeeInvoiceStatus::class];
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

    public function items(): HasMany
    {
        return $this->hasMany(FeeInvoiceItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /** বকেয়া invoice (due list-এর ভিত্তি) */
    public function scopeDue(Builder $query): Builder
    {
        return $query->whereIn('status', ['unpaid', 'partially_paid'])->where('due_amount', '>', 0);
    }

    public function isOverdue(): bool
    {
        return (float) $this->due_amount > 0 && $this->due_date->isPast();
    }
}
