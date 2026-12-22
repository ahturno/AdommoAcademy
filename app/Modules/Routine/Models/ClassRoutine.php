<?php

namespace App\Modules\Routine\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Subject;
use App\Modules\Hr\Models\Teacher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClassRoutine extends Model
{
    use BelongsToInstitute, SoftDeletes;

    public const DAYS = [
        'saturday' => 'Saturday', 'sunday' => 'Sunday', 'monday' => 'Monday',
        'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday',
        'friday' => 'Friday',
    ];

    protected $fillable = ['institute_id', 'batch_id', 'subject_id', 'teacher_id', 'day_of_week', 'start_time', 'end_time', 'room', 'status', 'notes'];

    protected $attributes = ['status' => 'active'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}

