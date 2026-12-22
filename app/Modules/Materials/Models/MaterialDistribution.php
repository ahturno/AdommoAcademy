<?php

namespace App\Modules\Materials\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Admission\Models\Student;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialDistribution extends Model
{
    use BelongsToInstitute;

    protected $fillable = ['institute_id', 'material_id', 'student_id', 'quantity', 'unit_price', 'distributed_on', 'note'];

    protected $attributes = ['quantity' => 1];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'decimal:2', 'distributed_on' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(function (MaterialDistribution $distribution) {
            $material = Material::withoutInstituteScope()->lockForUpdate()->findOrFail($distribution->material_id);
            if ($material->stock < $distribution->quantity) {
                throw new DomainException("Insufficient stock for {$material->name}: {$material->stock} available, {$distribution->quantity} requested.");
            }
            $distribution->unit_price ??= $material->price;
        });

        static::created(function (MaterialDistribution $distribution) {
            Material::withoutInstituteScope()->whereKey($distribution->material_id)
                ->decrement('stock', $distribution->quantity);
        });

        // Deleting a distribution returns the items to stock.
        static::deleted(function (MaterialDistribution $distribution) {
            Material::withoutInstituteScope()->whereKey($distribution->material_id)
                ->increment('stock', $distribution->quantity);
        });
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}

