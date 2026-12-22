<?php

namespace App\Filament\Resources;

use App\Enums\InstituteStatus;
use App\Filament\Resources\InstituteResource\Pages;
use App\Modules\Platform\Models\Institute;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InstituteResource extends Resource
{
    protected static ?string $model = Institute::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|\UnitEnum|null $navigationGroup = 'General Settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Institute';

    protected static ?string $pluralModelLabel = 'Institutes';

    protected static ?string $navigationLabel = 'Institutes';

    // Multi-tenant backend stays, but buyers never see/manage Institutes:
    // every form auto-assigns their institute, only Branch is selectable.
    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Institute Name')->required()->maxLength(150),
            TextInput::make('slug')->label('Slug')->required()->maxLength(80)->unique(ignoreRecord: true),
            TextInput::make('legal_name')->label('Legal Name')->maxLength(150),
            TextInput::make('email')->label('Email')->email()->maxLength(150),
            TextInput::make('phone')->label('Phone')->tel()->maxLength(30),
            Textarea::make('address')->label('Address'),
            Select::make('language')->label('Language')->options(['bn' => 'Bengali', 'en' => 'English'])->default('bn'),
            TextInput::make('currency_code')->label('Currency')->default('BDT')->maxLength(3),
            TextInput::make('timezone')->label('Timezone')->default('Asia/Dhaka')->maxLength(64),
            Select::make('status')->label('Status')->options(InstituteStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('slug')->label('Slug')->searchable(),
                TextColumn::make('phone')->label('Phone'),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstitutes::route('/'),
            'create' => Pages\CreateInstitute::route('/create'),
            'edit' => Pages\EditInstitute::route('/{record}/edit'),
        ];
    }
}
