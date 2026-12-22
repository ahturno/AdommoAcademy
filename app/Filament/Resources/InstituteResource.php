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

    protected static string|\UnitEnum|null $navigationGroup = 'প্ল্যাটফর্ম';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'প্রতিষ্ঠান';

    protected static ?string $pluralModelLabel = 'প্রতিষ্ঠানসমূহ';

    protected static ?string $navigationLabel = 'প্রতিষ্ঠানসমূহ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('প্রতিষ্ঠানের নাম')->required()->maxLength(150),
            TextInput::make('slug')->label('Slug')->required()->maxLength(80)->unique(ignoreRecord: true),
            TextInput::make('legal_name')->label('আইনি নাম')->maxLength(150),
            TextInput::make('email')->label('ইমেইল')->email()->maxLength(150),
            TextInput::make('phone')->label('ফোন')->tel()->maxLength(30),
            Textarea::make('address')->label('ঠিকানা'),
            Select::make('language')->label('ভাষা')->options(['bn' => 'বাংলা', 'en' => 'English'])->default('bn'),
            TextInput::make('currency_code')->label('মুদ্রা')->default('BDT')->maxLength(3),
            TextInput::make('timezone')->label('টাইমজোন')->default('Asia/Dhaka')->maxLength(64),
            Select::make('status')->label('অবস্থা')->options(InstituteStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('নাম')->searchable()->sortable(),
                TextColumn::make('slug')->label('Slug')->searchable(),
                TextColumn::make('phone')->label('ফোন'),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('সম্পাদনা'),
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
