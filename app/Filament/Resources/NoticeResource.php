<?php
namespace App\Filament\Resources;
use App\Filament\Resources\NoticeResource\Pages;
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
class NoticeResource extends Resource {
 protected static ?string $model = \App\Modules\Platform\Models\Notice::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';
 protected static string|\UnitEnum|null $navigationGroup = 'Notice';
 protected static ?int $navigationSort = 1;
 protected static ?string $navigationLabel = 'Notice List';
 protected static ?string $pluralModelLabel = 'Notices';
 protected static ?string $modelLabel = 'Notice';
 public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),TextInput::make('title')->label('Title')->required(),Textarea::make('body')->label('Notice Body')->required(),Select::make('batch_id')->label('Batch (empty = for everyone)')->relationship('batch','name')->searchable(),Select::make('status')->label('Status')->options(['draft'=>'Draft','published'=>'Published'])->required(),DatePicker::make('expires_on')->label('Expiry Date')] ); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('title')->label('Title')->searchable(),TextColumn::make('batch.name')->label('Batch'),TextColumn::make('status')->label('Status')->badge(),TextColumn::make('created_at')->label('Date')->date()])->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListNotices::route('/'),'create'=>Pages\CreateNotice::route('/create'),'edit'=>Pages\EditNotice::route('/{record}/edit')]; }
}
