<?php

namespace App\Modules\Academic\Models;

use App\Enums\BatchStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Admission\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Batch extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    /** ERD D8: capacity default ১০, soft limit, waitlist চালু */
    protected $attributes = [
        'capacity' => 10,
        'allow_over_capacity' => true,
        'waitlist_enabled' => true,
        'status' => 'active',
    ];

    protected $fillable = ['institute_id', 'branch_id', 'academic_session_id', 'academic_class_id', 'name', 'code', 'capacity', 'allow_over_capacity', 'waitlist_enabled', 'starts_on', 'ends_on', 'status', 'notes'];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'allow_over_capacity' => 'boolean', 'waitlist_enabled' => 'boolean', 'starts_on' => 'date', 'ends_on' => 'date', 'status' => BatchStatus::class];
    }

    use HasUuids;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'batch_subjects')->withTimestamps();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function activeEnrollments(): HasMany
    {
        return $this->enrollments()->where('status', EnrollmentStatus::Active);
    }

    public function waitlistedEnrollments(): HasMany
    {
        return $this->enrollments()->where('status', EnrollmentStatus::Waitlisted)->orderBy('created_at');
    }

    public function activeStudentCount(): int
    {
        return $this->activeEnrollments()->count();
    }

    /** Capacity soft limit (ERD D8): পূর্ণ হলেও block নয়, warning + waitlist */
    public function isFull(): bool
    {
        return $this->activeStudentCount() >= $this->capacity;
    }
}
