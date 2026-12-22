<?php

namespace App\Filament\Resources;

use App\Enums\BatchStatus;
use App\Filament\Resources\BatchResource\Pages;
use App\Modules\Academic\Models\Batch;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BatchResource extends Resource
{
    protected static ?string $model = Batch::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|\UnitEnum|null $navigationGroup = 'Academic Function';

    protected static ?int $navigationSort = 11;

    protected static ?string $modelLabel = 'Batch';

    protected static ?string $pluralModelLabel = 'Batches';

    protected static ?string $navigationLabel = 'Create Batch';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            Select::make('branch_id')->label('Branch')->relationship('branch', 'name')->required()->searchable()->preload(),
            Select::make('academic_session_id')->label('Academic Session')->relationship('academicSession', 'name')->required()->preload(),
            Select::make('academic_class_id')->label('Class')->relationship('academicClass', 'name')->required()->preload(),
            TextInput::make('name')->label('Batch Name')->required()->maxLength(150),
            TextInput::make('code')->label('Code')->required()->maxLength(30),
            TextInput::make('capacity')->label('Seats (Capacity)')->numeric()->default(10)->required()
                ->helperText('Usually 10 students; admission will not be blocked when full — a warning and waitlist will apply.'),
            Toggle::make('allow_over_capacity')->label('Admission beyond capacity is allowed (soft limit)')->default(true),
            Toggle::make('waitlist_enabled')->label('Enable Waitlist')->default(true),
            DatePicker::make('starts_on')->label('Start Date'),
            DatePicker::make('ends_on')->label('End Date'),
            Select::make('status')->label('Status')->options(BatchStatus::options())->default('active')->required(),
            Textarea::make('notes')->label('Notes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('code')->label('Code')->searchable(),
                TextColumn::make('academicClass.name')->label('Class'),
                TextColumn::make('branch.name')->label('Branch'),
                TextColumn::make('seats')->label('Students / Seats')
                    ->state(fn (Batch $record) => $record->activeStudentCount().' / '.$record->capacity)
                    ->badge()
                    ->color(fn (Batch $record) => $record->isFull() ? 'warning' : 'success'),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBatchs::route('/'),
            'create' => Pages\CreateBatch::route('/create'),
            'edit' => Pages\EditBatch::route('/{record}/edit'),
        ];
    }
}
