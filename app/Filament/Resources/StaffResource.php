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
use App\Filament\Resources\StaffResource\Pages;
use App\Modules\Hr\Models\Staff;
class StaffResource extends Resource {
 protected static ?string $model = Staff::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';
 protected static string|\UnitEnum|null $navigationGroup = 'Employee Management';
 protected static ?string $navigationLabel = 'Staff List';
 protected static ?string $modelLabel = 'Staff';
 protected static ?string $pluralModelLabel = 'Staff';
 protected static ?string $slug = 'staff';
 protected static ?int $navigationSort = 40;
 public static function form(Schema $schema): Schema { return $schema->components([
  Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
  TextInput::make('name')->label('Name')->required()->maxLength(150),
  TextInput::make('phone')->label('Phone')->tel()->maxLength(30),
  TextInput::make('email')->label('Email')->email()->maxLength(150),
  TextInput::make('designation')->label('Designation')->maxLength(100),
  TextInput::make('salary')->label('Salary')->numeric()->prefix('BDT')->default(0),
  DatePicker::make('joining_date')->label('Joining Date'),
  Select::make('status')->label('Status')->options(Staff::statusOptions())->required()->default('active'),
 ]); }
 public static function table(Table $table): Table { return $table->columns([
  TextColumn::make('name')->label('Name')->searchable(),
  TextColumn::make('designation')->label('Designation'),
  TextColumn::make('phone')->label('Phone')->searchable(),
  TextColumn::make('email')->label('Email'),
  TextColumn::make('salary')->label('Salary')->money('BDT'),
  TextColumn::make('joining_date')->label('Joining Date')->date(),
  TextColumn::make('status')->label('Status')->badge(),
 ])->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListStaff::route('/'),'create'=>Pages\CreateStaff::route('/create'),'edit'=>Pages\EditStaff::route('/{record}/edit')]; }
}
