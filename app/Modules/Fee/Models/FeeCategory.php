<?php

namespace App\Modules\Fee\Models;

use App\Enums\ActiveStatus;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeCategory extends Model
{
    use BelongsToInstitute, HasFactory, SoftDeletes;

    protected $attributes = ['status' => 'active'];

    protected $fillable = ['institute_id', 'name', 'slug', 'is_recurring', 'sort_order', 'status'];

    protected function casts(): array
    {
        return ['is_recurring' => 'boolean', 'sort_order' => 'integer', 'status' => ActiveStatus::class];
    }

    public function structures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(FeeInvoiceItem::class);
    }
}
