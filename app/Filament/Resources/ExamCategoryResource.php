<?php
namespace App\Filament\Resources;
use App\Filament\Resources\ExamCategoryResource\Pages;
use App\Modules\Exam\Models\ExamCategory;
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

class ExamCategoryResource extends Resource {
    protected static ?string $model = ExamCategory::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static string|\UnitEnum|null $navigationGroup = 'Result Management';
    protected static ?int $navigationSort = 0;
    protected static ?string $navigationLabel = 'Exam Category';
    public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),TextInput::make('name')->label('Category Name')->required()->maxLength(120),TextInput::make('slug')->label('Slug')->maxLength(40),Textarea::make('description')->label('Description')]); }
    public static function table(Table $table): Table {
        return $table->columns([TextColumn::make('name')->label('Category')->searchable(),TextColumn::make('slug')->label('Slug')])->recordActions([EditAction::make()->label('Edit')]);
    }
    public static function getPages(): array {
        return ['index'=>Pages\ListRecordsPage::route('/'),'create'=>Pages\CreateRecordPage::route('/create'),'edit'=>Pages\EditRecordPage::route('/{record}/edit')];
    }
}
