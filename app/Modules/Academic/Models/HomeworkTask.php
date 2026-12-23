<?php

namespace App\Modules\Academic\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HomeworkTask extends Model
{
    use BelongsToInstitute, SoftDeletes;

    public const TYPES = ['homework' => 'Homework', 'class_task' => 'Class Task'];

    public const STATUSES = ['assigned' => 'Assigned', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];

    protected $fillable = ['institute_id', 'batch_id', 'subject_id', 'title', 'description', 'type', 'assigned_on', 'due_on', 'status', 'attachment_path'];

    protected $attributes = ['type' => 'homework', 'status' => 'assigned'];

    protected function casts(): array
    {
        return ['assigned_on' => 'date', 'due_on' => 'date'];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}

