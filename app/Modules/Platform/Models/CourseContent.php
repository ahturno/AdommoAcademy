<?php
namespace App\Modules\Platform\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class CourseContent extends Model { use BelongsToInstitute, SoftDeletes;
    protected $fillable=['institute_id','batch_id','type','title','description','link','scheduled_at','status'];
    protected function casts(): array { return ['scheduled_at'=>'datetime']; } }
