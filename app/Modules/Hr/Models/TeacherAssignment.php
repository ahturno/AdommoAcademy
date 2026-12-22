<?php
namespace App\Modules\Hr\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class TeacherAssignment extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','teacher_id','batch_id','subject_id','payment_type','rate_amount','starts_on','ends_on','status'];
    protected function casts(): array { return ['starts_on'=>'date','ends_on'=>'date','rate_amount'=>'decimal:2','payment_type'=>\App\Enums\SalaryPaymentType::class]; }
    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
    public function batch(): BelongsTo { return $this->belongsTo(\App\Modules\Academic\Models\Batch::class); }
    public function subject(): BelongsTo { return $this->belongsTo(\App\Modules\Academic\Models\Subject::class); }
}
