<?php
namespace App\Filament\Pages;
use App\Modules\Fee\Models\AccountTransaction;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Hr\Models\AdvanceSalary;
use App\Modules\Hr\Models\SalaryPayment;
use App\Support\TenantContext;
use Filament\Pages\Page;

/** Accountant KPI summary: fee collection/due, ledger income/expense, salary paid. */
class AccountantPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calculator';
    protected static string|\UnitEnum|null $navigationGroup = 'Accountant';
    protected static ?int $navigationSort = 48;
    protected static ?string $navigationLabel = 'Accountant';
    protected static ?string $title = 'Accountant';
    protected static ?string $slug = 'accountant';
    protected string $view = 'filament.pages.accountant';

    /** @return array<string, float> */
    public function kpis(): array
    {
        $instituteId = TenantContext::id() ?? auth()->user()?->institute_id;
        $scope = fn ($query) => $query->withoutGlobalScopes()
            ->when($instituteId, fn ($q) => $q->where('institute_id', $instituteId));

        return [
            'fee_collected' => (float) $scope(FeePayment::query())->where('status', 'completed')->sum('amount'),
            'fee_due' => (float) $scope(FeeInvoice::query())->sum('due_amount'),
            'income' => (float) $scope(AccountTransaction::query())->where('direction', 'in')->sum('amount'),
            'expense' => (float) $scope(AccountTransaction::query())->where('direction', 'out')->sum('amount'),
            'salary_paid' => (float) $scope(SalaryPayment::query())->sum('amount'),
            'advance_paid' => (float) $scope(AdvanceSalary::query())->where('status', 'paid')->sum('amount'),
        ];
    }

    protected function getViewData(): array
    {
        return ['kpis' => $this->kpis()];
    }
}
