<?php

namespace App\Modules\Academic\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicSession extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $fillable = ['institute_id', 'name', 'starts_on', 'ends_on', 'is_current'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_current' => 'boolean'];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /** এক institute-এ একটাই current session (ERD 23) */
    protected static function booted(): void
    {
        static::saved(function (self $session) {
            if ($session->is_current) {
                static::withoutGlobalScopes()
                    ->where('institute_id', $session->institute_id)
                    ->whereKeyNot($session->getKey())
                    ->update(['is_current' => false]);
            }
        });
    }
}
