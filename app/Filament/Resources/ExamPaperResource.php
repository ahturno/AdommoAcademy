<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExamPaperResource\Pages;
use App\Modules\Exam\Models\ExamPaper;
use App\Support\TenantContext;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExamPaperResource extends Resource
{
    protected static ?string $model = ExamPaper::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Result Management';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Exam Papers';

    protected static ?string $pluralModelLabel = 'Exam Papers';

    protected static ?string $modelLabel = 'Exam Paper';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => TenantContext::resolveId()),
            Select::make('exam_id')->label('Exam')->relationship('exam', 'name')->required()->searchable(),
            Select::make('subject_id')->label('Subject')->relationship('subject', 'name')->required()->searchable(),
            DatePicker::make('exam_date')->label('Date'),
            TimePicker::make('start_time')->label('Start Time')->seconds(false),
            TextInput::make('duration_minutes')->label('Duration (minutes)')->numeric()->minValue(1),
            TextInput::make('full_marks')->label('Full Marks')->numeric()->required(),
            TextInput::make('mcq_full_marks')->label('MCQ Full Marks')->numeric()->minValue(0),
            TextInput::make('written_full_marks')->label('Written Full Marks')->numeric()->minValue(0),
            TextInput::make('pass_marks')->label('Pass Marks')->numeric()->required(),
            Select::make('status')->label('Status')->options([
                'draft' => 'Draft',
                'scheduled' => 'Scheduled',
                'held' => 'Held',
                'cancelled' => 'Cancelled',
            ])->default('draft'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('exam.name')->label('Exam')->searchable(),
                TextColumn::make('subject.name')->label('Subject'),
                TextColumn::make('exam_date')->label('Date')->date()->sortable(),
                TextColumn::make('start_time')->label('Start Time')
                    ->formatStateUsing(fn ($state) => $state ? \Illuminate\Support\Carbon::parse($state)->format('h:i A') : null),
                TextColumn::make('full_marks')->label('Full Marks'),
                TextColumn::make('mcq_full_marks')->label('MCQ Marks')->toggleable(),
                TextColumn::make('written_full_marks')->label('Written Marks')->toggleable(),
                TextColumn::make('pass_marks')->label('Pass Marks')->toggleable(),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExamPapers::route('/'),
            'create' => Pages\CreateExamPaper::route('/create'),
            'edit' => Pages\EditExamPaper::route('/{record}/edit'),
        ];
    }
}
