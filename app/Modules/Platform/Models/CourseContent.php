<?php
namespace App\Modules\Platform\Models;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
/** Live class / recorded class / class content entry for a batch. */
class CourseContent extends Model { use BelongsToInstitute, SoftDeletes;
    public const TYPES = ['live_class'=>'Live Class','recorded_class'=>'Recorded Class','class_content'=>'Class Content','question_bank'=>'Question Bank (legacy)'];
    public const STATUSES = ['active'=>'Active','draft'=>'Draft','cancelled'=>'Cancelled'];
    protected $fillable=['institute_id','batch_id','subject_id','type','title','description','link','file_path','scheduled_at','status'];
    protected $attributes=['status'=>'active'];
    protected function casts(): array { return ['scheduled_at'=>'datetime']; }
    public function batch(): BelongsTo { return $this->belongsTo(Batch::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); } }
