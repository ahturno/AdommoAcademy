<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExpenseCategoryResource\Pages;
use App\Modules\Finance\Models\FinanceCategory;
use App\Support\TenantContext;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExpenseCategoryResource extends Resource
{
    protected static ?string $model = FinanceCategory::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|\UnitEnum|null $navigationGroup = 'Expense';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Expense Category';

    protected static ?string $pluralModelLabel = 'Expense Categories';

    protected static ?string $navigationLabel = 'Expense Categories';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => TenantContext::resolveId()),
            // Type is fixed by this resource (shown, not picked) so an expense
            // category can never be turned into the other type by mistake.
            Select::make('type')->label('Type')->options(FinanceCategory::TYPES)
                ->default('expense')->disabled()->dehydrated(true)->required(),
            TextInput::make('name')->label('Category Name')->required()->maxLength(150),
            Select::make('status')->label('Status')
                ->options(['active' => 'Active', 'inactive' => 'Inactive'])
                ->default('active')->required()
                ->helperText('Inactive categories stay in old reports but are hidden from new expense entries.'),
            Textarea::make('notes')->label('Notes')->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Category Name')->searchable()->sortable(),
                TextColumn::make('type')->label('Type')->badge()
                    ->color(fn ($state) => $state === 'income' ? 'success' : 'warning')
                    ->formatStateUsing(fn ($state) => FinanceCategory::TYPES[$state] ?? $state),
                TextColumn::make('records_count')->label('Entries')->numeric()->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => $state === 'active' ? 'success' : 'gray'),
                TextColumn::make('notes')->label('Notes')->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')
                    ->options(['active' => 'Active', 'inactive' => 'Inactive']),
            ])
            ->recordActions([EditAction::make()->label('Edit')]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', 'expense')->withCount('records');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExpenseCategorys::route('/'),
            'create' => Pages\CreateExpenseCategory::route('/create'),
            'edit' => Pages\EditExpenseCategory::route('/{record}/edit'),
        ];
    }
}
