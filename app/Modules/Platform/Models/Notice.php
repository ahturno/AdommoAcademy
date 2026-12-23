<?php
namespace App\Modules\Platform\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class Notice extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','branch_id','batch_id','title','body','audience','status','published_at','expires_on','created_by','notice_category_id','send_sms','sms_dispatched_at','sms_queued_count'];
    protected function casts(): array { return ['published_at'=>'datetime','expires_on'=>'date','sms_dispatched_at'=>'datetime','send_sms'=>'boolean']; }
    public function category(): BelongsTo { return $this->belongsTo(NoticeCategory::class,'notice_category_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(\App\Modules\Academic\Models\Branch::class); }
    public function batch(): BelongsTo { return $this->belongsTo(\App\Modules\Academic\Models\Batch::class); }
}
