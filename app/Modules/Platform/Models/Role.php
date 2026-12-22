<?php
namespace App\Modules\Platform\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class Role extends Model {
    use BelongsToInstitute, SoftDeletes;
    protected $fillable = ['institute_id','name','slug','description','is_system','is_active'];
    protected function casts(): array { return ['is_system'=>'boolean','is_active'=>'boolean']; }
    public function permissions(): BelongsToMany { return $this->belongsToMany(Permission::class,'role_permissions'); }
    public function users(): BelongsToMany { return $this->belongsToMany(\App\Models\User::class,'user_roles')->withPivot('institute_id')->withTimestamps(); }
}
