<?php
namespace App\Filament\Resources;
use App\Filament\Resources\SalaryRecordResource\Pages;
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
class SalaryRecordResource extends Resource {
 protected static ?string $model = \App\Modules\Hr\Models\SalaryRecord::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
 protected static string|\UnitEnum|null $navigationGroup = 'Salary';
 protected static ?int $navigationSort = 1;
 protected static ?string $navigationLabel = 'Teacher Salary';
 protected static ?string $pluralModelLabel = 'Salary Records';
 protected static ?string $modelLabel = 'Salary Record';
 public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),Select::make('teacher_id')->label('Teacher')->relationship('teacher','name')->required()->searchable(),TextInput::make('salary_month')->label('Month (YYYY-MM)')->required(),TextInput::make('base_amount')->label('Basic Salary')->numeric()->required(),TextInput::make('bonus_amount')->label('Bonus')->numeric(),TextInput::make('deduction_amount')->label('Deduction')->numeric(),TextInput::make('net_amount')->label('Net Salary')->numeric()->required(),Select::make('status')->label('Status')->options(\App\Enums\SalaryStatus::options())->required()]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('teacher.name')->label('Teacher'),TextColumn::make('salary_month')->label('Month'),TextColumn::make('net_amount')->label('Net Salary')->money('BDT'),TextColumn::make('paid_amount')->label('Paid')->money('BDT'),TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn($s)=>$s?->label())])->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListSalaryRecords::route('/'),'create'=>Pages\CreateSalaryRecord::route('/create'),'edit'=>Pages\EditSalaryRecord::route('/{record}/edit')]; }
}
