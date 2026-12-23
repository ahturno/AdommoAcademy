<?php

namespace App\Modules\Platform\Models;

use App\Enums\InstituteStatus;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Branch;
use App\Modules\Admission\Models\Student;
use Database\Factories\InstituteFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Institute extends Model
{
    /** @use HasFactory<InstituteFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'legal_name', 'email', 'phone', 'address', 'logo_path',
        'primary_color', 'secondary_color', 'language', 'currency_code',
        'timezone', 'date_format', 'website','eiin','established_year','principal_name','motto', 'status', 'trial_ends_at', 'onboarded_at',
    ];

    /** uuid column-এই শুধু uuid বসবে, id auto-increment-ই থাকবে (ERD D3) */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'status' => InstituteStatus::class,
            'trial_ends_at' => 'datetime',
            'onboarded_at' => 'datetime',
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
