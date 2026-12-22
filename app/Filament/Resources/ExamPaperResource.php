<?php
namespace App\Filament\Resources;
use App\Filament\Resources\ExamPaperResource\Pages;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
 protected static string|\UnitEnum|null $navigationGroup = 'পরীক্ষা ও ফল';
 protected static ?int $navigationSort = 21;
 public static function form(Schema $schema): Schema { return $schema->components([Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute','name')->required(),Select::make('exam_id')->label('পরীক্ষা')->relationship('exam','name')->required()->searchable(),Select::make('subject_id')->label('বিষয়')->relationship('subject','name')->required()->searchable(),DatePicker::make('exam_date')->label('তারিখ'),TextInput::make('full_marks')->label('পূর্ণমান')->numeric()->required(),TextInput::make('pass_marks')->label('পাস নম্বর')->numeric()->required()]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('exam.name')->label('পরীক্ষা'),TextColumn::make('subject.name')->label('বিষয়'),TextColumn::make('full_marks')->label('পূর্ণমান'),TextColumn::make('exam_date')->label('তারিখ')->date()])->recordActions([EditAction::make()->label('সম্পাদনা')]); }
 public static function getPages(): array { return ['index'=>Pages\ListExamPapers::route('/'),'create'=>Pages\CreateExamPaper::route('/create'),'edit'=>Pages\EditExamPaper::route('/{record}/edit')]; }
}
