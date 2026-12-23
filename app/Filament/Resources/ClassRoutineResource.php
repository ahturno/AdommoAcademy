<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClassRoutineResource\Pages;
use App\Modules\Routine\Models\ClassRoutine;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClassRoutineResource extends Resource
{
    protected static ?string $model = ClassRoutine::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|\UnitEnum|null $navigationGroup = 'Class Routine';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Class Routine';

    protected static ?string $pluralModelLabel = 'Class Routines';

    protected static ?string $navigationLabel = 'View Class Routine';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            Select::make('batch_id')->label('Batch')->relationship('batch', 'name')->required()->searchable()->preload(),
            Select::make('subject_id')->label('Subject')->relationship('subject', 'name')->required()->searchable()->preload(),
            Select::make('teacher_id')->label('Teacher')->relationship('teacher', 'name')->searchable()->preload(),
            Select::make('day_of_week')->label('Day')->options(ClassRoutine::DAYS)->required(),
            TimePicker::make('start_time')->label('Start Time')->required()->seconds(false),
            TimePicker::make('end_time')->label('End Time')->required()->seconds(false),
            TextInput::make('room')->label('Room')->maxLength(60),
            Select::make('status')->label('Status')->options(['active' => 'Active', 'inactive' => 'Inactive'])->default('active')->required(),
            Textarea::make('notes')->label('Notes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('batch.name')->label('Batch')->searchable(),
                TextColumn::make('subject.name')->label('Subject'),
                TextColumn::make('teacher.name')->label('Teacher'),
                TextColumn::make('day_of_week')->label('Day')->formatStateUsing(fn ($state) => ClassRoutine::DAYS[$state] ?? $state)->badge(),
                TextColumn::make('start_time')->label('Start'),
                TextColumn::make('end_time')->label('End'),
                TextColumn::make('room')->label('Room'),
            ])
            ->filters([
                SelectFilter::make('batch_id')->label('Batch')->relationship('batch', 'name')->searchable(),
                SelectFilter::make('day_of_week')->label('Day')->options(ClassRoutine::DAYS),
            ])
            ->defaultSort('start_time')
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClassRoutines::route('/'),
            'create' => Pages\CreateClassRoutine::route('/create'),
            'edit' => Pages\EditClassRoutine::route('/{record}/edit'),
        ];
    }
}
