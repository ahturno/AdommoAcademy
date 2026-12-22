<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AcademicGroupResource\Pages;
use App\Modules\Academic\Models\AcademicGroup;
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

class AcademicGroupResource extends Resource
{
    protected static ?string $model = AcademicGroup::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Academic Function';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Group';

    protected static ?string $pluralModelLabel = 'Groups';

    protected static ?string $navigationLabel = 'Create Group';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            Select::make('academic_class_id')->label('Class')->relationship('academicClass', 'name')->searchable()->preload(),
            TextInput::make('name')->label('Group Name')->required()->maxLength(150),
            TextInput::make('code')->label('Code')->maxLength(30),
            Select::make('status')->label('Status')->options(['active' => 'Active', 'inactive' => 'Inactive'])->default('active')->required(),
            Textarea::make('notes')->label('Notes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Group Name')->searchable()->sortable(),
                TextColumn::make('code')->label('Code')->searchable(),
                TextColumn::make('academicClass.name')->label('Class'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAcademicGroups::route('/'),
            'create' => Pages\CreateAcademicGroup::route('/create'),
            'edit' => Pages\EditAcademicGroup::route('/{record}/edit'),
        ];
    }
}
