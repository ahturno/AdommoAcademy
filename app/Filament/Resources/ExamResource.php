<?php
namespace App\Filament\Resources;
use App\Filament\Resources\ExamResource\Pages;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
 protected static string|\UnitEnum|null $navigationGroup = 'পরীক্ষা ও ফল';
 protected static ?int $navigationSort = 20;
 public static function form(Schema $schema): Schema { return $schema->components([Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute','name')->required(),TextInput::make('name')->label('পরীক্ষার নাম')->required(),Select::make('exam_type')->label('ধরন')->options(\App\Enums\ExamType::options())->required(),DatePicker::make('starts_on')->label('শুরুর তারিখ')->required(),DatePicker::make('ends_on')->label('শেষ তারিখ'),Select::make('status')->label('অবস্থা')->options(\App\Enums\ExamStatus::options())->required(),Select::make('batches')->label('ব্যাচসমূহ')->relationship('batches','name')->multiple()->preload()]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->label('পরীক্ষা')->searchable(),TextColumn::make('exam_type')->label('ধরন')->formatStateUsing(fn($s)=>$s?->label()),TextColumn::make('starts_on')->label('তারিখ')->date(),TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn($s)=>$s?->label())])->recordActions([EditAction::make()->label('সম্পাদনা')]); }
 public static function getPages(): array { return ['index'=>Pages\ListExams::route('/'),'create'=>Pages\CreateExam::route('/create'),'edit'=>Pages\EditExam::route('/{record}/edit')]; }
}
