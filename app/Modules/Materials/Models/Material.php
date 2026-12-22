<?php

namespace App\Modules\Materials\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Material extends Model
{
    use BelongsToInstitute, SoftDeletes;

    protected $fillable = ['institute_id', 'material_category_id', 'name', 'code', 'price', 'stock', 'unit', 'status', 'notes'];

    protected $attributes = ['price' => 0, 'stock' => 0, 'status' => 'active'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'stock' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'material_category_id');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(MaterialDistribution::class);
    }
}

