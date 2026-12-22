<?php

namespace App\Filament\Widgets;

use App\Modules\Materials\Models\Material;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Material stock at a glance. Materials have no branch_id, so this is
 * institute-level stock; low stock is highlighted in red/amber.
 */
class MaterialsStockWidget extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 1;

    /** Stock at or below this is treated as low. */
    public const LOW_STOCK_THRESHOLD = 5;

    public const WARNING_STOCK_THRESHOLD = 15;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Materials Stock')
            ->description('Institute-level stock · red = low stock (≤ '.self::LOW_STOCK_THRESHOLD.')')
            ->query(
                Material::withoutGlobalScopes()
                    ->with('category')
                    ->orderBy('stock')
                    ->orderBy('name')
            )
            ->columns([
                TextColumn::make('name')->label('Material')->searchable(),
                TextColumn::make('category.name')->label('Category')->placeholder('—'),
                TextColumn::make('stock')
                    ->label('Stock')
                    ->badge()
                    ->color(fn (Material $record): string => match (true) {
                        $record->stock <= self::LOW_STOCK_THRESHOLD => 'danger',
                        $record->stock <= self::WARNING_STOCK_THRESHOLD => 'warning',
                        default => 'success',
                    })
                    ->formatStateUsing(fn (Material $record): string => number_format($record->stock).($record->unit ? ' '.$record->unit : ''))
                    ->sortable(),
                TextColumn::make('stock_status')
                    ->label('Status')
                    ->state(fn (Material $record): string => $record->stock <= self::LOW_STOCK_THRESHOLD ? 'Low Stock' : 'In Stock')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Low Stock' ? 'danger' : 'success'),
            ])
            ->paginated([10])
            ->emptyStateHeading('No materials yet')
            ->emptyStateDescription('Add materials from the Materials menu to see stock here.');
    }
}
