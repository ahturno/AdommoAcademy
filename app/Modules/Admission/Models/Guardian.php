<?php

namespace App\Modules\Admission\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guardian extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $fillable = ['institute_id', 'user_id', 'name', 'relation', 'phone', 'whatsapp_phone', 'email', 'occupation', 'address', 'nid_number'];

    protected function casts(): array
    {
        return [];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_guardians')
            ->withPivot(['institute_id', 'relation', 'is_primary', 'is_emergency_contact', 'receives_sms'])
            ->withTimestamps();
    }
}
