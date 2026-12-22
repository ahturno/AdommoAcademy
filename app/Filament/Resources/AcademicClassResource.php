<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Filament\Resources\AcademicClassResource\Pages;
use App\Modules\Academic\Models\AcademicClass;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AcademicClassResource extends Resource
{
    protected static ?string $model = AcademicClass::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|\UnitEnum|null $navigationGroup = 'একাডেমিক সেটআপ';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'ক্লাস';

    protected static ?string $pluralModelLabel = 'ক্লাসসমূহ';

    protected static ?string $navigationLabel = 'ক্লাসসমূহ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            TextInput::make('name')->label('ক্লাসের নাম (English)')->required()->maxLength(100),
            TextInput::make('name_bn')->label('ক্লাসের নাম (বাংলা)')->maxLength(100),
            TextInput::make('level_order')->label('ক্রম')->numeric()->default(0),
            Select::make('status')->label('অবস্থা')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('নাম')->searchable()->sortable(),
                TextColumn::make('name_bn')->label('বাংলা নাম')->searchable(),
                TextColumn::make('level_order')->label('ক্রম')->sortable(),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('সম্পাদনা'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAcademicClasss::route('/'),
            'create' => Pages\CreateAcademicClass::route('/create'),
            'edit' => Pages\EditAcademicClass::route('/{record}/edit'),
        ];
    }
}
