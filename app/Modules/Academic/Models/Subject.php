<?php

namespace App\Modules\Academic\Models;

use App\Enums\ActiveStatus;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subject extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $fillable = ['institute_id', 'name', 'name_bn', 'code', 'type', 'status'];

    protected function casts(): array
    {
        return ['status' => ActiveStatus::class];
    }
}
