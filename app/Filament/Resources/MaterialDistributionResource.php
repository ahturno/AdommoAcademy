<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaterialDistributionResource\Pages;
use App\Modules\Materials\Models\MaterialDistribution;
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

class MaterialDistributionResource extends Resource
{
    protected static ?string $model = MaterialDistribution::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static string|\UnitEnum|null $navigationGroup = 'Materials';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'Material Distribution';

    protected static ?string $pluralModelLabel = 'Material Distributions';

    protected static ?string $navigationLabel = 'Material Distribution';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            Select::make('material_id')->label('Material')->relationship('material', 'name')->required()->searchable()->preload(),
            Select::make('student_id')->label('Student')->relationship('student', 'name_en')->required()->searchable()->preload(),
            TextInput::make('quantity')->label('Quantity')->numeric()->default(1)->required()->minValue(1),
            DatePicker::make('distributed_on')->label('Distribution Date')->required()->default(now()),
            Textarea::make('note')->label('Note'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('distributed_on')->label('Date')->date()->sortable(),
                TextColumn::make('material.name')->label('Material')->searchable(),
                TextColumn::make('student.name_en')->label('Student')->searchable(),
                TextColumn::make('quantity')->label('Quantity'),
                TextColumn::make('unit_price')->label('Unit Price')->numeric(),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaterialDistributions::route('/'),
            'create' => Pages\CreateMaterialDistribution::route('/create'),
            'edit' => Pages\EditMaterialDistribution::route('/{record}/edit'),
        ];
    }
}
