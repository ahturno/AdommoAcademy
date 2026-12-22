<?php
namespace App\Modules\Hr\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class SalaryRecord extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','teacher_id','salary_month','base_amount','bonus_amount','deduction_amount','advance_amount','net_amount','paid_amount','status','notes'];
    protected function casts(): array { return ['base_amount'=>'decimal:2','bonus_amount'=>'decimal:2','deduction_amount'=>'decimal:2','advance_amount'=>'decimal:2','net_amount'=>'decimal:2','paid_amount'=>'decimal:2','status'=>\App\Enums\SalaryStatus::class]; }
    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
    public function payments(): HasMany { return $this->hasMany(SalaryPayment::class); }
    public function dueAmount(): float { return max(0,(float)$this->net_amount-(float)$this->paid_amount); }
}
