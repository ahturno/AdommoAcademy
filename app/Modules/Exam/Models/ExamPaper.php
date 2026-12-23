<?php
namespace App\Modules\Exam\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExamPaper extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','exam_id','subject_id','exam_date','start_time','duration_minutes','full_marks','pass_marks','mcq_full_marks','written_full_marks','status'];
    protected function casts(): array { return ['exam_date'=>'date','full_marks'=>'decimal:2','pass_marks'=>'decimal:2','mcq_full_marks'=>'decimal:2','written_full_marks'=>'decimal:2']; }
    public function exam(): BelongsTo { return $this->belongsTo(Exam::class); }
    public function subject(): BelongsTo { return $this->belongsTo(\App\Modules\Academic\Models\Subject::class); }
    public function marks(): HasMany { return $this->hasMany(ExamMark::class); }
}
