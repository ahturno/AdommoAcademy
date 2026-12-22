<?php
namespace App\Filament\Resources;
use App\Filament\Resources\NoticeCategoryResource\Pages;
use App\Modules\Platform\Models\NoticeCategory;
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

class NoticeCategoryResource extends Resource {
    protected static ?string $model = NoticeCategory::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static string|\UnitEnum|null $navigationGroup = 'Notice';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Notice Category';
    public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),TextInput::make('name')->label('Category Name')->required()->maxLength(120),Select::make('status')->label('Status')->options(['active'=>'Active','inactive'=>'Inactive'])->default('active')]); }
    public static function table(Table $table): Table {
        return $table->columns([TextColumn::make('name')->label('Category')->searchable(),TextColumn::make('status')->label('Status')->badge()])->recordActions([EditAction::make()->label('Edit')]);
    }
    public static function getPages(): array {
        return ['index'=>Pages\ListRecordsPage::route('/'),'create'=>Pages\CreateRecordPage::route('/create'),'edit'=>Pages\EditRecordPage::route('/{record}/edit')];
    }
}
