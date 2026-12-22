<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardBranchFilter;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Finance\Models\FinanceRecord;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Month-by-month income vs expense for a selected year, with fee
 * collection alongside. Income/expense are institute-level (no branch_id
 * on finance records); fee collection follows the branch filter.
 */
class MonthlyFinanceChartWidget extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Monthly Finance';

    protected ?string $description = 'Income vs expense by month (all branches) · Fee collection follows the branch filter';

    protected ?string $maxHeight = '320px';

    public ?string $filter = null;

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getFilters(): ?array
    {
        $years = [];
        for ($year = (int) now()->year; $year >= (int) now()->year - 4; $year--) {
            $years[(string) $year] = (string) $year;
        }

        return $years;
    }

    protected function getData(): array
    {
        $year = (int) ($this->filter ?? now()->year);
        $branchId = DashboardBranchFilter::branchId($this->pageFilters);

        $income = $this->monthlyFinance('income', $year);
        $expense = $this->monthlyFinance('expense', $year);
        $fee = $this->monthlyFees($year, $branchId);

        return [
            'datasets' => [
                [
                    'label' => 'Income',
                    'data' => $income,
                    'backgroundColor' => '#0EA968',
                ],
                [
                    'label' => 'Expense',
                    'data' => $expense,
                    'backgroundColor' => '#DC4A4A',
                ],
                [
                    'label' => 'Fee Collection',
                    'data' => $fee,
                    'backgroundColor' => '#0D3F73',
                ],
            ],
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        ];
    }

    /** @return array<int, float> 12 monthly totals, Jan first. */
    protected function monthlyFinance(string $type, int $year): array
    {
        $rows = FinanceRecord::withoutGlobalScopes()
            ->where('type', $type)
            ->whereYear('record_date', $year)
            ->get(['record_date', 'amount']);

        return $this->bucketByMonth($rows->map(fn ($r) => [(int) $r->record_date->month, (float) $r->amount]));
    }

    /** @return array<int, float> */
    protected function monthlyFees(int $year, ?int $branchId): array
    {
        $rows = DashboardBranchFilter::apply(
            FeePayment::withoutGlobalScopes()->where('status', 'completed')->whereYear('paid_on', $year),
            $branchId,
        )->get(['paid_on', 'amount']);

        return $this->bucketByMonth($rows->map(fn ($r) => [(int) $r->paid_on->month, (float) $r->amount]));
    }

    /** @param iterable<array{0: int, 1: float}> $pairs @return array<int, float> */
    protected function bucketByMonth(iterable $pairs): array
    {
        $months = array_fill(0, 12, 0.0);
        foreach ($pairs as [$month, $amount]) {
            if ($month >= 1 && $month <= 12) {
                $months[$month - 1] += $amount;
            }
        }

        return $months;
    }
}
