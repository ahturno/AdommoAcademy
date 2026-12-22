<?php

namespace App\Filament\Support;

use App\Modules\Academic\Models\Branch;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared "All Branches" dashboard filter.
 *
 * Only models that really have a branch_id column are filtered by branch:
 * students, attendance sessions, fee invoices, fee payments and teachers.
 * Finance records, materials and staff have no branch_id, so widgets that
 * show them stay institute-level and say so instead of faking a filter.
 */
class DashboardBranchFilter
{
    public const ALL = 'all';

    /** Branch id selected on the dashboard, or null for "All Branches". */
    public static function branchId(?array $pageFilters): ?int
    {
        $value = $pageFilters['branch_id'] ?? null;

        if ($value === null || $value === '' || $value === self::ALL) {
            return null;
        }

        return (int) $value;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $branches = Branch::withoutGlobalScopes()
            ->where('status', 'active')
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        return [self::ALL => 'All Branches'] + $branches;
    }

    public static function label(?int $branchId): string
    {
        if ($branchId === null) {
            return 'All Branches';
        }

        return Branch::withoutGlobalScopes()->whereKey($branchId)->value('name') ?? 'All Branches';
    }

    /** Apply the branch filter to a query whose table has branch_id. */
    public static function apply(Builder $query, ?int $branchId, string $column = 'branch_id'): Builder
    {
        return $query->when($branchId !== null, fn (Builder $q) => $q->where($column, $branchId));
    }
}
