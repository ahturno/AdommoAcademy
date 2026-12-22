<?php

namespace App\Filament\Pages;

use App\Filament\Support\DashboardBranchFilter;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;

/**
 * ADOMMO ERP dashboard with an "All Branches" filter.
 *
 * The selected branch is shared with every widget through page filters
 * (and persisted in the session by Filament), so the summary, attendance
 * and fee numbers follow the chosen branch. Widgets whose data has no
 * branch (finance records, materials, staff) stay institute-level.
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Dashboard';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('branch_id')
                ->label('Branch')
                ->options(fn (): array => DashboardBranchFilter::options())
                ->default(DashboardBranchFilter::ALL)
                ->selectablePlaceholder(false)
                ->live(),
        ]);
    }

    /** Two widget columns on desktop, full-width rows where widgets ask for it. */
    public function getColumns(): int | array
    {
        return 2;
    }
}
