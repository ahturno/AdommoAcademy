<?php

namespace App\Modules\Finance\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinanceCategory extends Model
{
    use BelongsToInstitute, SoftDeletes;

    public const TYPES = ['income' => 'Income', 'expense' => 'Expense'];

    protected $fillable = ['institute_id', 'type', 'name', 'status', 'notes'];

    protected $attributes = ['status' => 'active'];

    public function records(): HasMany
    {
        return $this->hasMany(FinanceRecord::class);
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

