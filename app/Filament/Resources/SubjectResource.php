<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Filament\Resources\SubjectResource\Pages;
use App\Modules\Academic\Models\Subject;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|\UnitEnum|null $navigationGroup = 'Academic Function';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Subject';

    protected static ?string $pluralModelLabel = 'Subjects';

    protected static ?string $navigationLabel = 'Create Subject';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            TextInput::make('name')->label('Subject Name (English)')->required()->maxLength(150),
            TextInput::make('name_bn')->label('Subject Name (Bengali)')->maxLength(150),
            TextInput::make('code')->label('Code')->maxLength(30),
            Select::make('type')->label('Type')->options(['general' => 'General', 'science' => 'Science', 'commerce' => 'Business Studies', 'arts' => 'Humanities', 'language' => 'Language', 'other' => 'Other']),
            Select::make('status')->label('Status')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('name_bn')->label('Bengali Name')->searchable(),
                TextColumn::make('code')->label('Code')->searchable(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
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
