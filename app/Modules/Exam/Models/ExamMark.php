<?php
namespace App\Modules\Exam\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExamMark extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','exam_paper_id','student_id','batch_id','mcq_marks','written_marks','total_marks','grade','grade_point','is_absent','remarks','entered_by'];
    protected function casts(): array { return ['mcq_marks'=>'decimal:2','written_marks'=>'decimal:2','total_marks'=>'decimal:2','grade_point'=>'decimal:2','is_absent'=>'boolean']; }
    public function paper(): BelongsTo { return $this->belongsTo(ExamPaper::class,'exam_paper_id'); }
    public function student(): BelongsTo { return $this->belongsTo(\App\Modules\Admission\Models\Student::class); }
    public function batch(): BelongsTo { return $this->belongsTo(\App\Modules\Academic\Models\Batch::class); }
}
