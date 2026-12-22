<?php

namespace App\Modules\Academic\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicGroup extends Model
{
    use BelongsToInstitute, SoftDeletes;

    protected $fillable = ['institute_id', 'academic_class_id', 'name', 'code', 'status', 'notes'];

    protected $attributes = ['status' => 'active'];

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }
}

