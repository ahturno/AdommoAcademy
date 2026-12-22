<?php
namespace App\Modules\Fee\Models;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Admission\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
class OnlinePaymentRequest extends Model { use BelongsToInstitute, SoftDeletes;
    protected $fillable=['institute_id','student_id','amount','method','transaction_id','sender_phone','status','note'];
    protected function casts(): array { return ['amount'=>'decimal:2']; }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); } }
