<?php
namespace App\Modules\Hr\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class Staff extends Model {
    use BelongsToInstitute, HasUuids, SoftDeletes;
    protected $table = 'staff';
    protected $fillable = ['institute_id','name','phone','email','designation','salary','joining_date','status','name_bn','gender','date_of_birth','nid_number','blood_group','address','emergency_contact','photo_path'];
    protected $attributes = ['status' => 'active', 'salary' => 0];
    protected function casts(): array { return ['salary'=>'decimal:2','joining_date'=>'date']; }
    public function uniqueIds(): array { return ['uuid']; }
    public static function statusOptions(): array { return ['active'=>'Active','inactive'=>'Inactive','on_leave'=>'On Leave']; }
    public function attendance(): HasMany { return $this->hasMany(StaffAttendance::class); }
}
