<?php
namespace App\Modules\Platform\Models;
use Illuminate\Database\Eloquent\Model;
class ActivityLog extends Model { protected $fillable=['institute_id','user_id','action','description'];
    public static function record(?int $instituteId, string $action, ?string $description=null): void {
        static::create(['institute_id'=>$instituteId,'user_id'=>auth()->id(),'action'=>$action,'description'=>$description]);
    } }
