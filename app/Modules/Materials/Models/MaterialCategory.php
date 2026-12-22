<?php

namespace App\Modules\Materials\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaterialCategory extends Model
{
    use BelongsToInstitute, SoftDeletes;

    protected $fillable = ['institute_id', 'name', 'status', 'notes'];

    protected $attributes = ['status' => 'active'];

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }
}

