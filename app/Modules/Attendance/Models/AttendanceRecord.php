<?php

namespace App\Modules\Attendance\Models;

use App\Enums\AttendanceStatus;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Admission\Models\Student;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendanceRecord extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $attributes = ['status' => 'present'];

    protected $fillable = ['institute_id', 'attendance_session_id', 'student_id', 'status', 'check_in_at', 'check_out_at', 'remarks', 'absent_sms_sent_at'];

    protected function casts(): array
    {
        return ['status' => AttendanceStatus::class, 'check_in_at' => 'datetime', 'check_out_at' => 'datetime', 'absent_sms_sent_at' => 'datetime'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
