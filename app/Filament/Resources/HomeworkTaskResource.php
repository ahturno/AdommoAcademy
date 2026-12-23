<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HomeworkTaskResource\Pages;
use App\Modules\Academic\Models\HomeworkTask;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HomeworkTaskResource extends Resource
{
    protected static ?string $model = HomeworkTask::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Homework & Class Task';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Homework / Class Task';

    protected static ?string $pluralModelLabel = 'Homework & Class Tasks';

    protected static ?string $navigationLabel = 'Homework & Class Task';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            Select::make('batch_id')->label('Batch')->relationship('batch', 'name')->required()->searchable()->preload(),
            Select::make('subject_id')->label('Subject')->relationship('subject', 'name')->required()->searchable()->preload(),
            TextInput::make('title')->label('Title')->required()->maxLength(200),
            Textarea::make('description')->label('Description'),
            Select::make('type')->label('Type')->options(HomeworkTask::TYPES)->default('homework')->required(),
            DatePicker::make('assigned_on')->label('Assigned Date')->required()->default(now()),
            DatePicker::make('due_on')->label('Due Date'),
            Select::make('status')->label('Status')->options(HomeworkTask::STATUSES)->default('assigned')->required(),
            FileUpload::make('attachment_path')->label('Attachment (PDF / Image)')
                ->disk('public')->directory('homework-attachments')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(5120)
                ->helperText('Optional worksheet or question file, max 5 MB.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Title')->searchable(),
                TextColumn::make('batch.name')->label('Batch'),
                TextColumn::make('subject.name')->label('Subject'),
                TextColumn::make('type')->label('Type')->formatStateUsing(fn ($state) => HomeworkTask::TYPES[$state] ?? $state)->badge(),
                TextColumn::make('assigned_on')->label('Assigned')->date(),
                TextColumn::make('due_on')->label('Due')->date()->sortable(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('attachment_path')->label('Attachment')
                    ->formatStateUsing(fn ($state) => $state ? 'Download' : '—')
                    ->url(fn (HomeworkTask $record) => $record->attachment_path
                        ? \Illuminate\Support\Facades\Storage::disk('public')->url($record->attachment_path)
                        : null)
                    ->openUrlInNewTab(),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHomeworkTasks::route('/'),
            'create' => Pages\CreateHomeworkTask::route('/create'),
            'edit' => Pages\EditHomeworkTask::route('/{record}/edit'),
        ];
    }
}
