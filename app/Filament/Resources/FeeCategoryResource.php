<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Filament\Resources\FeeCategoryResource\Pages;
use App\Modules\Fee\Models\FeeCategory;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FeeCategoryResource extends Resource
{
    protected static ?string $model = FeeCategory::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Fee Category';

    protected static ?string $pluralModelLabel = 'Fee Categories';

    protected static ?string $navigationLabel = 'Fee Categories';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            TextInput::make('name')->label('Category Name')->required()->maxLength(100)
                ->helperText('e.g. Monthly Tuition, Admission Fee, Exam Fee'),
            TextInput::make('slug')->label('Code (Slug)')->required()->maxLength(80)
                ->helperText('Lowercase English, e.g. monthly_tuition'),
            Toggle::make('is_recurring')->label('Recurring Monthly'),
            TextInput::make('sort_order')->label('Sort Order')->numeric()->default(0),
            Select::make('status')->label('Status')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Fee Category')->searchable()->sortable(),
                TextColumn::make('slug')->label('Code'),
                IconColumn::make('is_recurring')->label('Monthly')->boolean(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([EditAction::make()->label('Edit')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFeeCategories::route('/'),
            'create' => Pages\CreateFeeCategory::route('/create'),
            'edit' => Pages\EditFeeCategory::route('/{record}/edit'),
        ];
    }
}
