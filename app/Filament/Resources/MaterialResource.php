<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaterialResource\Pages;
use App\Modules\Materials\Models\Material;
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

class MaterialResource extends Resource
{
    protected static ?string $model = Material::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|\UnitEnum|null $navigationGroup = 'Materials';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Material';

    protected static ?string $pluralModelLabel = 'Materials';

    protected static ?string $navigationLabel = 'Materials';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            Select::make('material_category_id')->label('Category')->relationship('category', 'name')->searchable()->preload(),
            TextInput::make('name')->label('Material Name')->required()->maxLength(150),
            TextInput::make('code')->label('Code')->maxLength(30),
            TextInput::make('price')->label('Price')->numeric()->default(0)->minValue(0),
            TextInput::make('stock')->label('Stock')->numeric()->default(0)->minValue(0),
            TextInput::make('unit')->label('Unit')->maxLength(30),
            Select::make('status')->label('Status')->options(['active' => 'Active', 'inactive' => 'Inactive'])->default('active')->required(),
            Textarea::make('notes')->label('Notes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Material Name')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Category'),
                TextColumn::make('price')->label('Price')->numeric(),
                TextColumn::make('stock')->label('Stock')->badge()->color(fn ($state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaterials::route('/'),
            'create' => Pages\CreateMaterial::route('/create'),
            'edit' => Pages\EditMaterial::route('/{record}/edit'),
        ];
    }
}
