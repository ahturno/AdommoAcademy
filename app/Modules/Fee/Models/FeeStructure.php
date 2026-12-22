<?php

namespace App\Modules\Fee\Models;

use App\Enums\ActiveStatus;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\AcademicSession;
use App\Modules\Academic\Models\Batch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeStructure extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $attributes = ['billing_cycle' => 'monthly', 'status' => 'active'];

    protected $fillable = ['institute_id', 'fee_category_id', 'academic_class_id', 'batch_id', 'academic_session_id', 'amount', 'billing_cycle', 'effective_from', 'effective_to', 'status'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'effective_from' => 'date', 'effective_to' => 'date', 'status' => ActiveStatus::class];
    }

    public function feeCategory(): BelongsTo
    {
        return $this->belongsTo(FeeCategory::class);
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }
}
