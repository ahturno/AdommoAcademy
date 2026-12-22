<?php
namespace App\Filament\Resources;
use App\Filament\Resources\SalaryRecordResource\Pages;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
 protected static string|\UnitEnum|null $navigationGroup = 'শিক্ষক ও বেতন';
 protected static ?int $navigationSort = 31;
 public static function form(Schema $schema): Schema { return $schema->components([Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute','name')->required(),Select::make('teacher_id')->label('শিক্ষক')->relationship('teacher','name')->required()->searchable(),TextInput::make('salary_month')->label('মাস (YYYY-MM)')->required(),TextInput::make('base_amount')->label('মূল বেতন')->numeric()->required(),TextInput::make('bonus_amount')->label('বোনাস')->numeric(),TextInput::make('deduction_amount')->label('কর্তন')->numeric(),TextInput::make('net_amount')->label('নিট বেতন')->numeric()->required(),Select::make('status')->label('অবস্থা')->options(\App\Enums\SalaryStatus::options())->required()]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('teacher.name')->label('শিক্ষক'),TextColumn::make('salary_month')->label('মাস'),TextColumn::make('net_amount')->label('নিট বেতন')->money('BDT'),TextColumn::make('paid_amount')->label('পরিশোধিত')->money('BDT'),TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn($s)=>$s?->label())])->recordActions([EditAction::make()->label('সম্পাদনা')]); }
 public static function getPages(): array { return ['index'=>Pages\ListSalaryRecords::route('/'),'create'=>Pages\CreateSalaryRecord::route('/create'),'edit'=>Pages\EditSalaryRecord::route('/{record}/edit')]; }
}
