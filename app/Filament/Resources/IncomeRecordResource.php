<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IncomeRecordResource\Pages;
use App\Modules\Finance\Models\FinanceRecord;
use App\Support\TenantContext;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class IncomeRecordResource extends Resource
{
    protected static ?string $model = FinanceRecord::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-trending-up';

    protected static string|\UnitEnum|null $navigationGroup = 'Income';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Income';

    protected static ?string $pluralModelLabel = 'Income Report';

    protected static ?string $navigationLabel = 'Income Report';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => TenantContext::resolveId()),
            Hidden::make('type')->default('income'),
            // Only income categories of this institute; inactive ones are hidden
            // for new entries but kept selectable on the record that already uses one.
            Select::make('finance_category_id')->label('Category')->required()->searchable()->preload()
                ->relationship('category', 'name', modifyQueryUsing: fn ($query, ?FinanceRecord $record) => $query
                    ->where('institute_id', TenantContext::resolveId() ?? 0)
                    ->where('type', 'income')
                    ->where(fn ($q) => $q->where('status', 'active')
                        ->when($record?->finance_category_id, fn ($q2, $id) => $q2->orWhere('id', $id)))
                    ->orderBy('name')),
            TextInput::make('amount')->label('Amount')->numeric()->required()
                ->minValue(0.01)->prefix('BDT'),
            DatePicker::make('record_date')->label('Date')->required()->default(now()),
            Select::make('method')->label('Method')->options(FinanceRecord::METHODS)
                ->default('cash')->required(),
            TextInput::make('paid_to_source')->label('Received From (Source)')->maxLength(150)
                ->placeholder('e.g. Donation, Book sale, Admission form fee'),
            Textarea::make('note')->label('Note')->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('record_date')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('category.name')->label('Category')->searchable()->placeholder('—'),
                TextColumn::make('paid_to_source')->label('Received From (Source)')->searchable()->placeholder('—'),
                TextColumn::make('method')->label('Method')->badge()
                    ->formatStateUsing(fn ($state) => FinanceRecord::METHODS[$state] ?? $state),
                TextColumn::make('amount')->label('Amount')->money('BDT')->sortable(),
                TextColumn::make('note')->label('Note')->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('finance_category_id')->label('Category')
                    ->relationship('category', 'name', modifyQueryUsing: fn ($query) => $query
                        ->where('institute_id', TenantContext::resolveId() ?? 0)
                        ->where('type', 'income')->orderBy('name')),
                SelectFilter::make('method')->label('Method')->options(FinanceRecord::METHODS),
                Filter::make('record_date')->label('Date')
                    ->schema([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('record_date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('record_date', '<=', $date))),
            ])
            ->defaultSort('record_date', 'desc')
            ->recordActions([EditAction::make()->label('Edit')]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', 'income');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIncomeRecords::route('/'),
            'create' => Pages\CreateIncomeRecord::route('/create'),
            'edit' => Pages\EditIncomeRecord::route('/{record}/edit'),
        ];
    }
}
