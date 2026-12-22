<?php

namespace App\Modules\Leads\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use BelongsToInstitute, SoftDeletes;

    public const STATUSES = [
        'new' => 'New', 'contacted' => 'Contacted', 'interested' => 'Interested',
        'admitted' => 'Admitted', 'lost' => 'Lost',
    ];

    protected $fillable = ['institute_id', 'name', 'phone', 'class_interest', 'source', 'status', 'follow_up_on', 'note'];

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return ['follow_up_on' => 'date'];
    }
}

