<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AcademicSessionResource\Pages;
use App\Modules\Academic\Models\AcademicSession;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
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

    protected static string|\UnitEnum|null $navigationGroup = 'Academic Function';

    protected static ?int $navigationSort = 12;

    protected static ?string $modelLabel = 'Academic Session';

    protected static ?string $pluralModelLabel = 'Academic Sessions';

    protected static ?string $navigationLabel = 'Academic Session';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            TextInput::make('name')->label('Academic Session (e.g. 2027)')->required()->maxLength(50),
            DatePicker::make('starts_on')->label('Start Date')->required(),
            DatePicker::make('ends_on')->label('End Date')->required(),
            Toggle::make('is_current')->label('Current Academic Session'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Academic Session')->searchable()->sortable(),
                TextColumn::make('starts_on')->label('Start Date')->date('d/m/Y'),
                TextColumn::make('ends_on')->label('End Date')->date('d/m/Y'),
                IconColumn::make('is_current')->label('Current')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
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
