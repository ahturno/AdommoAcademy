<?php

namespace App\Modules\Attendance\Models;

use App\Enums\AttendanceSessionStatus;
use App\Models\Concerns\BelongsToInstitute;
use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Branch;
use App\Modules\Academic\Models\Subject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendanceSession extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $attributes = ['source' => 'manual', 'status' => 'submitted'];

    protected $fillable = ['institute_id', 'branch_id', 'batch_id', 'subject_id', 'attendance_date', 'taken_by', 'taken_at', 'source', 'status', 'notes'];

    protected function casts(): array
    {
        return ['attendance_date' => 'date', 'taken_at' => 'datetime', 'status' => AttendanceSessionStatus::class];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function takenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'taken_by');
    }

    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function absentRecords(): HasMany
    {
        return $this->records()->where('status', 'absent');
    }
}
