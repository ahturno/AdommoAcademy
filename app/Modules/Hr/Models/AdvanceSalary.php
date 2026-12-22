<?php
namespace App\Modules\Hr\Models;
use App\Models\Concerns\BelongsToInstitute;
use App\Support\TenantContext;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class AdvanceSalary extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','person_type','person_id','amount','month','note','status'];
    protected $attributes = ['status' => 'pending', 'amount' => 0];
    protected function casts(): array { return ['amount'=>'decimal:2','person_id'=>'integer']; }
    public static function personTypeOptions(): array { return ['teacher'=>'Teacher','staff'=>'Staff']; }
    public static function statusOptions(): array { return ['pending'=>'Pending','approved'=>'Approved','paid'=>'Paid','rejected'=>'Rejected']; }

    protected static function booted(): void
    {
        // No FK can cover the polymorphic-ish person reference, so guard it here:
        // the person must exist in the same institute.
        static::saving(function (self $advance) {
            if (empty($advance->institute_id) && TenantContext::id()) {
                $advance->institute_id = TenantContext::id();
            }
            if ($advance->person() === null) {
                throw new DomainException('Advance salary person not found in this institute.');
            }
        });
    }

    public function person(): Teacher|Staff|null
    {
        return match ($this->person_type) {
            'teacher' => Teacher::withoutGlobalScopes()
                ->where('institute_id', $this->institute_id)->find($this->person_id),
            'staff' => Staff::withoutGlobalScopes()
                ->where('institute_id', $this->institute_id)->find($this->person_id),
            default => null,
        };
    }

    public function getPersonNameAttribute(): ?string { return $this->person()?->name; }
}
