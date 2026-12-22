<?php
namespace App\Modules\Platform\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class NoticeCategory extends Model { use BelongsToInstitute, SoftDeletes; protected $fillable=['institute_id','name','status']; }
