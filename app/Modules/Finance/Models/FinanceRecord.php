<?php

namespace App\Modules\Finance\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinanceRecord extends Model
{
    use BelongsToInstitute, SoftDeletes;

    public const METHODS = ['cash' => 'Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank'];

    protected $fillable = ['institute_id', 'finance_category_id', 'type', 'amount', 'record_date', 'method', 'paid_to_source', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'record_date' => 'date'];
    }

    protected static function booted(): void
    {
        // Record type always mirrors its category type.
        static::saving(function (FinanceRecord $record) {
            if ($record->finance_category_id) {
                $category = FinanceCategory::withoutInstituteScope()->find($record->finance_category_id);
                if ($category) {
                    $record->type = $category->type;
                }
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'finance_category_id');
    }

    public function scopeIncome(Builder $query): Builder
    {
        return $query->where('type', 'income');
    }

    public function scopeExpense(Builder $query): Builder
    {
        return $query->where('type', 'expense');
    }
}

