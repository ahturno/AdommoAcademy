<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardBranchFilter;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Finance\Models\FinanceRecord;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Yearly report overview: income, expense, fee collection and net for
 * the last five years. Income/expense are institute-level; fee
 * collection follows the dashboard branch filter.
 */
class YearlyFinanceWidget extends Widget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected static ?int $sort = 6;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.widgets.yearly-finance';

    /** @return array<int, array{year: int, income: float, expense: float, fee: float, net: float}> */
    public function getYears(): array
    {
        $branchId = DashboardBranchFilter::branchId($this->pageFilters);
        $rows = [];

        for ($year = (int) now()->year; $year >= (int) now()->year - 4; $year--) {
            $income = (float) FinanceRecord::withoutGlobalScopes()->income()
                ->whereYear('record_date', $year)->sum('amount');
            $expense = (float) FinanceRecord::withoutGlobalScopes()->expense()
                ->whereYear('record_date', $year)->sum('amount');
            $fee = (float) DashboardBranchFilter::apply(
                FeePayment::withoutGlobalScopes()->where('status', 'completed')->whereYear('paid_on', $year),
                $branchId,
            )->sum('amount');

            $rows[] = [
                'year' => $year,
                'income' => $income,
                'expense' => $expense,
                'fee' => $fee,
                'net' => $income + $fee - $expense,
            ];
        }

        return $rows;
    }

    public function getBranchLabel(): string
    {
        return DashboardBranchFilter::label(DashboardBranchFilter::branchId($this->pageFilters));
    }
}
