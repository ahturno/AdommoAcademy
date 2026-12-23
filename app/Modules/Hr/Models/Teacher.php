<?php
namespace App\Modules\Hr\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class Teacher extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','user_id','branch_id','teacher_code','name','name_bn','phone','email','gender','date_of_birth','qualification','designation','address','joined_on','status','nid_number','blood_group','emergency_contact','photo_path','bank_account'];
    protected function casts(): array { return ['date_of_birth'=>'date','joined_on'=>'date','status'=>\App\Enums\TeacherStatus::class]; }

    use HasUuids;
    public function uniqueIds(): array { return ['uuid']; }
    public function branch(): BelongsTo { return $this->belongsTo(\App\Modules\Academic\Models\Branch::class); }
    public function assignments(): HasMany { return $this->hasMany(TeacherAssignment::class); }
    public function salaryRecords(): HasMany { return $this->hasMany(SalaryRecord::class); }
}
