<?php
namespace App\Filament\Resources;
use App\Filament\Resources\ExamPaperResource\Pages;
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
class ExamPaperResource extends Resource {
 protected static ?string $model = \App\Modules\Exam\Models\ExamPaper::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
 protected static string|\UnitEnum|null $navigationGroup = 'Result Management';
 protected static ?int $navigationSort = 2;
 protected static ?string $navigationLabel = 'Exam Papers';
 protected static ?string $pluralModelLabel = 'Exam Papers';
 protected static ?string $modelLabel = 'Exam Paper';
 public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),Select::make('exam_id')->label('Exam')->relationship('exam','name')->required()->searchable(),Select::make('subject_id')->label('Subject')->relationship('subject','name')->required()->searchable(),DatePicker::make('exam_date')->label('Date'),TextInput::make('full_marks')->label('Full Marks')->numeric()->required(),TextInput::make('pass_marks')->label('Pass Marks')->numeric()->required()]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('exam.name')->label('Exam'),TextColumn::make('subject.name')->label('Subject'),TextColumn::make('full_marks')->label('Full Marks'),TextColumn::make('exam_date')->label('Date')->date()])->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListExamPapers::route('/'),'create'=>Pages\CreateExamPaper::route('/create'),'edit'=>Pages\EditExamPaper::route('/{record}/edit')]; }
}
