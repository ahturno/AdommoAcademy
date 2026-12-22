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
use App\Filament\Resources\StaffAttendanceResource\Pages;
use App\Modules\Hr\Models\StaffAttendance;
class StaffAttendanceResource extends Resource {
 protected static ?string $model = StaffAttendance::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';
 protected static string|\UnitEnum|null $navigationGroup = 'Employee Management';
 protected static ?string $navigationLabel = 'Staff Attendance';
 protected static ?string $modelLabel = 'Staff Attendance';
 protected static ?string $pluralModelLabel = 'Staff Attendance';
 protected static ?string $slug = 'staff-attendance';
 protected static ?int $navigationSort = 41;
 public static function form(Schema $schema): Schema { return $schema->components([
  Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
  Select::make('staff_id')->label('Staff')->relationship('staff','name')->required()->searchable(),
  DatePicker::make('date')->label('Date')->required()->default(now()),
  Select::make('status')->label('Status')->options(StaffAttendance::statusOptions())->required()->default('present'),
  Textarea::make('note')->label('Note'),
 ]); }
 public static function table(Table $table): Table { return $table->columns([
  TextColumn::make('staff.name')->label('Staff')->searchable(),
  TextColumn::make('date')->label('Date')->date()->sortable(),
  TextColumn::make('status')->label('Status')->badge(),
  TextColumn::make('note')->label('Note'),
 ])->defaultSort('date','desc')->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListStaffAttendance::route('/'),'create'=>Pages\CreateStaffAttendance::route('/create'),'edit'=>Pages\EditStaffAttendance::route('/{record}/edit')]; }
}
