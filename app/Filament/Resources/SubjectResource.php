<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Filament\Resources\SubjectResource\Pages;
use App\Modules\Academic\Models\Subject;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|\UnitEnum|null $navigationGroup = 'একাডেমিক সেটআপ';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'বিষয়';

    protected static ?string $pluralModelLabel = 'বিষয়সমূহ';

    protected static ?string $navigationLabel = 'বিষয়সমূহ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            TextInput::make('name')->label('বিষয়ের নাম (English)')->required()->maxLength(150),
            TextInput::make('name_bn')->label('বিষয়ের নাম (বাংলা)')->maxLength(150),
            TextInput::make('code')->label('কোড')->maxLength(30),
            Select::make('type')->label('ধরন')->options(['general' => 'সাধারণ', 'science' => 'বিজ্ঞান', 'commerce' => 'ব্যবসায় শিক্ষা', 'arts' => 'মানবিক', 'language' => 'ভাষা', 'other' => 'অন্যান্য']),
            Select::make('status')->label('অবস্থা')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('নাম')->searchable()->sortable(),
                TextColumn::make('name_bn')->label('বাংলা নাম')->searchable(),
                TextColumn::make('code')->label('কোড')->searchable(),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('সম্পাদনা'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubjects::route('/'),
            'create' => Pages\CreateSubject::route('/create'),
            'edit' => Pages\EditSubject::route('/{record}/edit'),
        ];
    }
}
