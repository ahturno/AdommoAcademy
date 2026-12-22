<?php
namespace App\Modules\Hr\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
class StaffAttendance extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $table = 'staff_attendance';
    protected $fillable = ['institute_id','staff_id','date','status','note'];
    protected $attributes = ['status' => 'present'];
    protected function casts(): array { return ['date'=>'date']; }
    public static function statusOptions(): array { return ['present'=>'Present','absent'=>'Absent','late'=>'Late','leave'=>'Leave']; }
    public function staff(): BelongsTo { return $this->belongsTo(Staff::class); }
}
