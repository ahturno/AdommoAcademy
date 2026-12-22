<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IncomeRecordResource\Pages;
use App\Modules\Finance\Models\FinanceRecord;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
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
            Select::make('institute_id')->label('Institute')->relationship('institute', 'name')->required()->searchable()->preload(),
            Hidden::make('type')->default('income'),
            Select::make('finance_category_id')->label('Category')->relationship('category', 'name', modifyQueryUsing: fn ($query) => $query->where('type', 'income'))->required()->searchable()->preload(),
            TextInput::make('amount')->label('Amount')->numeric()->required()->minValue(0),
            DatePicker::make('record_date')->label('Date')->required()->default(now()),
            Select::make('method')->label('Method')->options(FinanceRecord::METHODS),
            TextInput::make('paid_to_source')->label('Received From (Source)')->maxLength(150),
            Textarea::make('note')->label('Note'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('record_date')->label('Date')->date()->sortable(),
                TextColumn::make('category.name')->label('Category')->searchable(),
                TextColumn::make('paid_to_source')->label('Received From (Source)')->searchable(),
                TextColumn::make('method')->label('Method')->badge(),
                TextColumn::make('amount')->label('Amount')->numeric()->sortable(),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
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
