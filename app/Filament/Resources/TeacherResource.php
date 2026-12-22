<?php
namespace App\Filament\Resources;
use App\Filament\Resources\TeacherResource\Pages;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class TeacherResource extends Resource {
 protected static ?string $model = \App\Modules\Hr\Models\Teacher::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';
 protected static string|\UnitEnum|null $navigationGroup = 'শিক্ষক ও বেতন';
 protected static ?int $navigationSort = 30;
 public static function form(Schema $schema): Schema { return $schema->components([Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute','name')->required(),TextInput::make('teacher_code')->label('শিক্ষক কোড')->required(),TextInput::make('name')->label('নাম (English)')->required(),TextInput::make('name_bn')->label('নাম (বাংলা)'),TextInput::make('phone')->label('ফোন')->tel(),TextInput::make('email')->label('ইমেইল')->email(),TextInput::make('designation')->label('পদবি'),DatePicker::make('joined_on')->label('যোগদানের তারিখ'),Select::make('status')->label('অবস্থা')->options(\App\Enums\TeacherStatus::options())->required()]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('teacher_code')->label('কোড')->searchable(),TextColumn::make('name')->label('নাম')->searchable(),TextColumn::make('phone')->label('ফোন'),TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn($s)=>$s?->label())])->recordActions([EditAction::make()->label('সম্পাদনা')]); }
 public static function getPages(): array { return ['index'=>Pages\ListTeachers::route('/'),'create'=>Pages\CreateTeacher::route('/create'),'edit'=>Pages\EditTeacher::route('/{record}/edit')]; }
}
