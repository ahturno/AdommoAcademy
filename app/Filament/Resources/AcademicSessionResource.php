<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AcademicSessionResource\Pages;
use App\Modules\Academic\Models\AcademicSession;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AcademicSessionResource extends Resource
{
    protected static ?string $model = AcademicSession::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|\UnitEnum|null $navigationGroup = 'একাডেমিক সেটআপ';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'শিক্ষাবর্ষ';

    protected static ?string $pluralModelLabel = 'শিক্ষাবর্ষসমূহ';

    protected static ?string $navigationLabel = 'শিক্ষাবর্ষসমূহ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            TextInput::make('name')->label('শিক্ষাবর্ষ (যেমন 2027)')->required()->maxLength(50),
            DatePicker::make('starts_on')->label('শুরুর তারিখ')->required(),
            DatePicker::make('ends_on')->label('শেষের তারিখ')->required(),
            Toggle::make('is_current')->label('বর্তমান শিক্ষাবর্ষ'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('শিক্ষাবর্ষ')->searchable()->sortable(),
                TextColumn::make('starts_on')->label('শুরু')->date('d/m/Y'),
                TextColumn::make('ends_on')->label('শেষ')->date('d/m/Y'),
                IconColumn::make('is_current')->label('বর্তমান')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->label('সম্পাদনা'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAcademicSessions::route('/'),
            'create' => Pages\CreateAcademicSession::route('/create'),
            'edit' => Pages\EditAcademicSession::route('/{record}/edit'),
        ];
    }
}
