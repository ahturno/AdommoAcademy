<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardBranchFilter;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Finance\Models\FinanceRecord;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Finance review for a chosen date range.
 *
 * Fee collection follows the dashboard branch filter (fee payments have
 * branch_id). Income/expense records have no branch_id, so those two are
 * institute-level and labelled as such.
 */
class FinanceReviewWidget extends Widget implements HasForms
{
    use InteractsWithForms, InteractsWithPageFilters {
        InteractsWithForms::__get insteadof InteractsWithPageFilters;
    }

    protected static bool $isLazy = false;

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 1;

    protected string $view = 'filament.widgets.finance-review';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'from_date' => now()->startOfMonth()->toDateString(),
            'to_date' => today()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(2)
            ->components([
                DatePicker::make('from_date')->label('From')->live(),
                DatePicker::make('to_date')->label('To')->live(),
            ]);
    }

    /** @return array{income: float, expense: float, fee: float, net: float, branch: string, from: string, to: string} */
    public function getTotals(): array
    {
        $from = Carbon::parse($this->data['from_date'] ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($this->data['to_date'] ?? today())->endOfDay();
        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $branchId = DashboardBranchFilter::branchId($this->pageFilters);

        $income = (float) FinanceRecord::withoutGlobalScopes()->income()
            ->whereDate('record_date', '>=', $from->toDateString())->whereDate('record_date', '<=', $to->toDateString())
            ->sum('amount');

        $expense = (float) FinanceRecord::withoutGlobalScopes()->expense()
            ->whereDate('record_date', '>=', $from->toDateString())->whereDate('record_date', '<=', $to->toDateString())
            ->sum('amount');

        $fee = (float) DashboardBranchFilter::apply(
            FeePayment::withoutGlobalScopes()->where('status', 'completed')
                ->whereDate('paid_on', '>=', $from->toDateString())->whereDate('paid_on', '<=', $to->toDateString()),
            $branchId,
        )->sum('amount');

        return [
            'income' => $income,
            'expense' => $expense,
            'fee' => $fee,
            'net' => $income + $fee - $expense,
            'branch' => DashboardBranchFilter::label($branchId),
            'from' => $from->format('d M Y'),
            'to' => $to->format('d M Y'),
        ];
    }
}
