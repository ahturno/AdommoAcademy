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
use App\Filament\Resources\AdvanceSalaryResource\Pages;
use App\Modules\Hr\Models\AdvanceSalary;
use App\Modules\Hr\Models\Staff;
use App\Modules\Hr\Models\Teacher;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
class AdvanceSalaryResource extends Resource {
 protected static ?string $model = AdvanceSalary::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
 protected static string|\UnitEnum|null $navigationGroup = 'Salary';
 protected static ?string $navigationLabel = 'Advance Salary';
 protected static ?string $modelLabel = 'Advance Salary';
 protected static ?string $pluralModelLabel = 'Advance Salaries';
 protected static ?string $slug = 'advance-salaries';
 protected static ?int $navigationSort = 43;
 public static function form(Schema $schema): Schema { return $schema->components([
  Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
  Select::make('person_type')->label('Person Type')->options(AdvanceSalary::personTypeOptions())->required()->live()
   ->afterStateUpdated(fn (Set $set) => $set('person_id', null)),
  Select::make('person_id')->label('Teacher / Staff')->required()->searchable()
   ->options(function (Get $get) {
       $query = match ($get('person_type')) {
           'teacher' => Teacher::withoutGlobalScopes(),
           'staff' => Staff::withoutGlobalScopes(),
           default => null,
       };
       if ($query === null) return [];
       return $query->when($get('institute_id'), fn ($q) => $q->where('institute_id', $get('institute_id')))
           ->pluck('name', 'id')->all();
   }),
  TextInput::make('amount')->label('Amount')->numeric()->prefix('BDT')->required(),
  TextInput::make('month')->label('Month (YYYY-MM)')->required()->maxLength(7)->placeholder(now()->format('Y-m')),
  Select::make('status')->label('Status')->options(AdvanceSalary::statusOptions())->required()->default('pending'),
  Textarea::make('note')->label('Note'),
 ]); }
 public static function table(Table $table): Table { return $table->columns([
  TextColumn::make('person_name')->label('Name'),
  TextColumn::make('person_type')->label('Type')->badge(),
  TextColumn::make('amount')->label('Amount')->money('BDT'),
  TextColumn::make('month')->label('Month'),
  TextColumn::make('status')->label('Status')->badge(),
  TextColumn::make('note')->label('Note'),
 ])->defaultSort('month','desc')->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListAdvanceSalaries::route('/'),'create'=>Pages\CreateAdvanceSalary::route('/create'),'edit'=>Pages\EditAdvanceSalary::route('/{record}/edit')]; }
}
