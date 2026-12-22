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
use App\Filament\Resources\CombineResultResource\Pages;
use App\Modules\Exam\Models\CombineResult;
use App\Modules\Exam\Models\Exam;
use Filament\Actions\ViewAction;
use Filament\Schemas\Components\Utilities\Get;
class CombineResultResource extends Resource {
 protected static ?string $model = CombineResult::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-trophy';
 protected static string|\UnitEnum|null $navigationGroup = 'Result Management';
 protected static ?string $navigationLabel = 'Combine Result';
 protected static ?string $modelLabel = 'Combine Result';
 protected static ?string $pluralModelLabel = 'Combine Results';
 protected static ?string $slug = 'combine-results';
 protected static ?int $navigationSort = 45;
 public static function form(Schema $schema): Schema { return $schema->components([
  Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
  TextInput::make('name')->label('Name')->required()->maxLength(200),
  Select::make('exam_ids')->label('Exams')->multiple()->required()->searchable()
   ->options(fn (Get $get) => Exam::withoutGlobalScopes()
       ->when($get('institute_id'), fn ($q) => $q->where('institute_id', $get('institute_id')))
       ->pluck('name', 'id')->all()),
  Select::make('batch_id')->label('Batch (optional)')->relationship('batch','name')->searchable(),
  Select::make('status')->label('Status')->options(CombineResult::statusOptions())->required()->default('draft'),
 ]); }
 public static function table(Table $table): Table { return $table->columns([
  TextColumn::make('name')->label('Name')->searchable(),
  TextColumn::make('batch.name')->label('Batch'),
  TextColumn::make('exam_ids')->label('Exams')->formatStateUsing(fn ($state) => is_array($state) ? count($state).' exam(s)' : '-'),
  TextColumn::make('status')->label('Status')->badge(),
 ])->recordActions([
  ViewAction::make()->label('View Merit'),
  EditAction::make()->label('Edit'),
 ]); }
 public static function getPages(): array { return ['index'=>Pages\ListCombineResults::route('/'),'create'=>Pages\CreateCombineResult::route('/create'),'view'=>Pages\ViewCombineResult::route('/{record}'),'edit'=>Pages\EditCombineResult::route('/{record}/edit')]; }
}
