<?php
namespace App\Modules\Exam\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExamCategory extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','name','slug','description','sort_order','status'];
    protected function casts(): array { return ['sort_order'=>'integer']; }
    public function exams(): HasMany { return $this->hasMany(Exam::class); }
}
