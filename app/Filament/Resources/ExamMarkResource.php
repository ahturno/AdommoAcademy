<?php
namespace App\Filament\Resources;
use App\Filament\Resources\ExamMarkResource\Pages;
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
class ExamMarkResource extends Resource {
 protected static ?string $model = \App\Modules\Exam\Models\ExamMark::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';
 protected static string|\UnitEnum|null $navigationGroup = 'Result Management';
 protected static ?int $navigationSort = 3;
 protected static ?string $navigationLabel = 'Exam Marks';
 protected static ?string $pluralModelLabel = 'Exam Marks';
 protected static ?string $modelLabel = 'Exam Mark';
 public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),Select::make('exam_paper_id')->label('Subject/Paper')->relationship('paper','id')->required(),Select::make('student_id')->label('Student')->relationship('student','name_en')->required()->searchable(),TextInput::make('mcq_marks')->label('MCQ Marks')->numeric(),TextInput::make('written_marks')->label('Written Marks')->numeric(),TextInput::make('total_marks')->label('Total Marks')->numeric(),TextInput::make('grade')->label('Grade')] ); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('student.name_en')->label('Student')->searchable(),TextColumn::make('paper.subject.name')->label('Subject'),TextColumn::make('total_marks')->label('Total'),TextColumn::make('grade')->label('Grade')->badge()])->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListExamMarks::route('/'),'create'=>Pages\CreateExamMark::route('/create'),'edit'=>Pages\EditExamMark::route('/{record}/edit')]; }
}
