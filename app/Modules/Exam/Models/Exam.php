<?php
namespace App\Modules\Exam\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class Exam extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','exam_category_id','academic_session_id','academic_class_id','name','exam_type','format','starts_on','ends_on','status','result_published_at','instructions','venue','created_by'];
    protected function casts(): array { return ['starts_on'=>'date','ends_on'=>'date','result_published_at'=>'datetime','exam_type'=>\App\Enums\ExamType::class,'status'=>\App\Enums\ExamStatus::class]; }

    use HasUuids;
    public function uniqueIds(): array { return ['uuid']; }
    public function category(): BelongsTo { return $this->belongsTo(ExamCategory::class,'exam_category_id'); }
    public function academicClass(): BelongsTo { return $this->belongsTo(\App\Modules\Academic\Models\AcademicClass::class); }
    public function batches(): BelongsToMany { return $this->belongsToMany(\App\Modules\Academic\Models\Batch::class,'exam_batches')->withPivot('institute_id')->withTimestamps(); }
    public function papers(): HasMany { return $this->hasMany(ExamPaper::class); }
}
