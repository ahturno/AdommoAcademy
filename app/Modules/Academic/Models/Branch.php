<?php

namespace App\Modules\Academic\Models;

use App\Enums\ActiveStatus;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $fillable = ['institute_id', 'name', 'code', 'address', 'phone', 'email', 'is_main', 'status'];

    protected function casts(): array
    {
        return ['is_main' => 'boolean', 'status' => ActiveStatus::class];
    }

    use HasUuids;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }
}
