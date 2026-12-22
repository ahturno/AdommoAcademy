<?php
namespace App\Modules\Hr\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SalaryPayment extends Model {
 use BelongsToInstitute;
 protected $fillable=['institute_id','salary_record_id','amount','method','reference','paid_on','recorded_by'];
 protected function casts(): array { return ['amount'=>'decimal:2','paid_on'=>'date']; }
 public function salaryRecord(): BelongsTo { return $this->belongsTo(SalaryRecord::class); }
}
