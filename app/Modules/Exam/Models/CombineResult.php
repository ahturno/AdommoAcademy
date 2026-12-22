<?php
namespace App\Modules\Exam\Models;
use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Academic\Models\Batch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class CombineResult extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','name','exam_ids','batch_id','status'];
    protected $attributes = ['status' => 'draft'];
    protected function casts(): array { return ['exam_ids'=>'array']; }
    public static function statusOptions(): array { return ['draft'=>'Draft','published'=>'Published']; }
    public function batch(): BelongsTo { return $this->belongsTo(Batch::class); }
    /** Exams named in exam_ids, restricted to this institute. */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class, 'institute_id', 'institute_id')
            ->whereIn('id', array_map('intval', $this->exam_ids ?? []));
    }
}
