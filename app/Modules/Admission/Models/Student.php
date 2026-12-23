<?php

namespace App\Modules\Admission\Models;

use App\Enums\AdmissionType;
use App\Enums\BloodGroup;
use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\Concerns\BelongsToInstitute;
use App\Models\User;
use App\Modules\Academic\Models\Branch;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $fillable = ['institute_id', 'user_id', 'branch_id', 'student_code', 'name_en', 'name_bn', 'gender', 'date_of_birth', 'religion', 'blood_group', 'phone', 'whatsapp_phone', 'email', 'present_address', 'permanent_address', 'previous_school', 'photo_path', 'admission_date', 'admission_type', 'referred_by', 'father_name','mother_name','nationality','birth_certificate_no','nid_number','status', 'deactivated_at', 'deactivation_reason'];

    protected function casts(): array
    {
        return ['gender' => Gender::class, 'blood_group' => BloodGroup::class, 'admission_type' => AdmissionType::class, 'status' => StudentStatus::class, 'date_of_birth' => 'date', 'admission_date' => 'date', 'deactivated_at' => 'datetime'];
    }

    use HasUuids;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardians')
            ->withPivot(['institute_id', 'relation', 'is_primary', 'is_emergency_contact', 'receives_sms'])
            ->withTimestamps();
    }

    public function primaryGuardian(): ?Guardian
    {
        return $this->guardians()->wherePivot('is_primary', true)->first()
            ?? $this->guardians()->first();
    }
}
