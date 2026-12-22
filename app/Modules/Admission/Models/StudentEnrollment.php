<?php

namespace App\Modules\Admission\Models;

use App\Enums\EnrollmentStatus;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Academic\Models\AcademicSession;
use App\Modules\Academic\Models\Batch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentEnrollment extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $fillable = ['institute_id', 'student_id', 'batch_id', 'academic_session_id', 'status', 'enrolled_on', 'left_on', 'monthly_fee_amount', 'discount_percent', 'roll_number', 'transfer_reason', 'previous_enrollment_id'];

    protected function casts(): array
    {
        return ['status' => EnrollmentStatus::class, 'enrolled_on' => 'date', 'left_on' => 'date', 'monthly_fee_amount' => 'decimal:2', 'discount_percent' => 'decimal:2', 'roll_number' => 'integer'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function previousEnrollment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_enrollment_id');
    }
}
