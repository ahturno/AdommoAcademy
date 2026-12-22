<?php

namespace App\Modules\Academic\Models;

use App\Enums\ActiveStatus;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicClass extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $fillable = ['institute_id', 'name', 'name_bn', 'level_order', 'status'];

    protected function casts(): array
    {
        return ['level_order' => 'integer', 'status' => ActiveStatus::class];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }
}
