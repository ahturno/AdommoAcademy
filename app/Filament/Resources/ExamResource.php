<?php
namespace App\Filament\Resources;
use App\Filament\Resources\ExamResource\Pages;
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
class ExamResource extends Resource {
 protected static ?string $model = \App\Modules\Exam\Models\Exam::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
 protected static string|\UnitEnum|null $navigationGroup = 'Result Management';
 protected static ?int $navigationSort = 1;
 protected static ?string $navigationLabel = 'Exam List';
 protected static ?string $pluralModelLabel = 'Exams';
 protected static ?string $modelLabel = 'Exam';
 public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),TextInput::make('name')->label('Exam Name')->required(),Select::make('exam_type')->label('Type')->options(\App\Enums\ExamType::options())->required(),DatePicker::make('starts_on')->label('Start Date')->required(),DatePicker::make('ends_on')->label('End Date'),Select::make('status')->label('Status')->options(\App\Enums\ExamStatus::options())->required(),Select::make('batches')->label('Batches')->relationship('batches','name')->multiple()->preload()]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->label('Exam')->searchable(),TextColumn::make('exam_type')->label('Type')->formatStateUsing(fn($s)=>$s?->label()),TextColumn::make('starts_on')->label('Date')->date(),TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn($s)=>$s?->label())])->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListExams::route('/'),'create'=>Pages\CreateExam::route('/create'),'edit'=>Pages\EditExam::route('/{record}/edit')]; }
}
