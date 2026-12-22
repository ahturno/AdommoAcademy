<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaterialCategoryResource\Pages;
use App\Modules\Materials\Models\MaterialCategory;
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

class MaterialCategoryResource extends Resource
{
    protected static ?string $model = MaterialCategory::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static string|\UnitEnum|null $navigationGroup = 'Materials';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Material Category';

    protected static ?string $pluralModelLabel = 'Material Categories';

    protected static ?string $navigationLabel = 'Material Categories';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            TextInput::make('name')->label('Category Name')->required()->maxLength(150),
            Select::make('status')->label('Status')->options(['active' => 'Active', 'inactive' => 'Inactive'])->default('active')->required(),
            Textarea::make('notes')->label('Notes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Category Name')->searchable()->sortable(),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaterialCategorys::route('/'),
            'create' => Pages\CreateMaterialCategory::route('/create'),
            'edit' => Pages\EditMaterialCategory::route('/{record}/edit'),
        ];
    }
}
