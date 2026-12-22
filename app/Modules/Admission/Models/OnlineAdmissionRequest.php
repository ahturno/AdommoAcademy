<?php
namespace App\Modules\Admission\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class OnlineAdmissionRequest extends Model {
    use BelongsToInstitute, HasUuids, SoftDeletes;
    protected $fillable = ['institute_id','applicant_name','phone','class_interest','guardian_phone','status','note'];
    protected $attributes = ['status' => 'pending'];
    public function uniqueIds(): array { return ['uuid']; }
    public static function statusOptions(): array { return ['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected']; }
    public function approve(): bool { return $this->update(['status' => 'approved']); }
    public function reject(): bool { return $this->update(['status' => 'rejected']); }
}
