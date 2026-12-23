<?php

namespace App\Filament\Resources;

use App\Enums\ExamStatus;
use App\Enums\ExamType;
use App\Filament\Resources\ExamResource\Pages;
use App\Modules\Academic\Models\AcademicSession;
use App\Modules\Exam\Models\Exam;
use App\Support\TenantContext;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExamResource extends Resource
{
    protected static ?string $model = Exam::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Result Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Exam List';

    protected static ?string $pluralModelLabel = 'Exams';

    protected static ?string $modelLabel = 'Exam';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => TenantContext::resolveId()),
            TextInput::make('name')->label('Exam Name')->required()->maxLength(200),
            Select::make('exam_category_id')->label('Exam Category')
                ->relationship('category', 'name')->searchable()->preload(),
            Select::make('academic_session_id')->label('Session')
                ->options(fn () => AcademicSession::withoutGlobalScopes()
                    ->when(TenantContext::resolveId(), fn ($q, $id) => $q->where('institute_id', $id))
                    ->orderByDesc('starts_on')->pluck('name', 'id'))
                ->searchable(),
            Select::make('academic_class_id')->label('Class')
                ->relationship('academicClass', 'name')->searchable()->preload(),
            Select::make('exam_type')->label('Type')->options(ExamType::options())->required(),
            Select::make('format')->label('Format')->options([
                'mixed' => 'Mixed (MCQ + Written)',
                'mcq' => 'MCQ Only',
                'written' => 'Written Only',
            ])->default('mixed'),
            DatePicker::make('starts_on')->label('Start Date')->required(),
            DatePicker::make('ends_on')->label('End Date'),
            TextInput::make('venue')->label('Venue')->maxLength(200)
                ->placeholder('e.g. Main Campus, Room 3'),
            Select::make('status')->label('Status')->options(ExamStatus::options())->required(),
            Select::make('batches')->label('Batches')->relationship('batches', 'name')->multiple()->preload(),
            Textarea::make('instructions')->label('Instructions')
                ->helperText('Shown to students/guardians, e.g. bring admit card, arrive 15 minutes early.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Exam')->searchable(),
                TextColumn::make('category.name')->label('Category')->toggleable(),
                TextColumn::make('academicClass.name')->label('Class')->toggleable(),
                TextColumn::make('exam_type')->label('Type')->formatStateUsing(fn ($s) => $s?->label()),
                TextColumn::make('starts_on')->label('Date')->date()->sortable(),
                TextColumn::make('venue')->label('Venue')->toggleable(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($s) => $s?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExams::route('/'),
            'create' => Pages\CreateExam::route('/create'),
            'edit' => Pages\EditExam::route('/{record}/edit'),
        ];
    }
}
