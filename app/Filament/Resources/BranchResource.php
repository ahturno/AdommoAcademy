<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Filament\Resources\BranchResource\Pages;
use App\Modules\Academic\Models\Branch;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BranchResource extends Resource
{
    protected static ?string $model = Branch::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static string|\UnitEnum|null $navigationGroup = 'Branch Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Branch';

    protected static ?string $pluralModelLabel = 'Branches';

    protected static ?string $navigationLabel = 'Create Branch';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('Institute')->relationship('institute', 'name')->required()->searchable()->preload(),
            TextInput::make('name')->label('Branch Name')->required()->maxLength(150),
            TextInput::make('code')->label('Code')->required()->maxLength(30),
            Textarea::make('address')->label('Address'),
            TextInput::make('phone')->label('Phone')->tel()->maxLength(30),
            TextInput::make('email')->label('Email')->email()->maxLength(150),
            Toggle::make('is_main')->label('Main Branch'),
            Select::make('status')->label('Status')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('code')->label('Code')->searchable(),
                TextColumn::make('institute.name')->label('Institute'),
                IconColumn::make('is_main')->label('Main Branch')->boolean(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBranchs::route('/'),
            'create' => Pages\CreateBranch::route('/create'),
            'edit' => Pages\EditBranch::route('/{record}/edit'),
        ];
    }
}
