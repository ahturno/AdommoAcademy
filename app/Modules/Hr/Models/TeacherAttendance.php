<?php
namespace App\Modules\Hr\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
class TeacherAttendance extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $table = 'teacher_attendance';
    protected $fillable = ['institute_id','teacher_id','date','status','note'];
    protected $attributes = ['status' => 'present'];
    protected function casts(): array { return ['date'=>'date']; }
    public static function statusOptions(): array { return ['present'=>'Present','absent'=>'Absent','late'=>'Late']; }
    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
}
