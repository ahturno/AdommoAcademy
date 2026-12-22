<?php
namespace App\Filament\Resources;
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
use App\Filament\Resources\TeacherAttendanceResource\Pages;
use App\Modules\Hr\Models\TeacherAttendance;
class TeacherAttendanceResource extends Resource {
 protected static ?string $model = TeacherAttendance::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';
 protected static string|\UnitEnum|null $navigationGroup = 'Teachers Management';
 protected static ?string $navigationLabel = 'Teacher Attendance List';
 protected static ?string $modelLabel = 'Teacher Attendance';
 protected static ?string $pluralModelLabel = 'Teacher Attendance';
 protected static ?string $slug = 'teacher-attendance';
 protected static ?int $navigationSort = 42;
 public static function form(Schema $schema): Schema { return $schema->components([
  Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
  Select::make('teacher_id')->label('Teacher')->relationship('teacher','name')->required()->searchable(),
  DatePicker::make('date')->label('Date')->required()->default(now()),
  Select::make('status')->label('Status')->options(TeacherAttendance::statusOptions())->required()->default('present'),
  Textarea::make('note')->label('Note'),
 ]); }
 public static function table(Table $table): Table { return $table->columns([
  TextColumn::make('teacher.name')->label('Teacher')->searchable(),
  TextColumn::make('date')->label('Date')->date()->sortable(),
  TextColumn::make('status')->label('Status')->badge(),
  TextColumn::make('note')->label('Note'),
 ])->defaultSort('date','desc')->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListTeacherAttendance::route('/'),'create'=>Pages\CreateTeacherAttendance::route('/create'),'edit'=>Pages\EditTeacherAttendance::route('/{record}/edit')]; }
}
