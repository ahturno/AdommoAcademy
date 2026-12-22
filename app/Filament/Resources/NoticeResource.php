<?php
namespace App\Filament\Resources;
use App\Filament\Resources\NoticeResource\Pages;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
 protected static string|\UnitEnum|null $navigationGroup = 'যোগাযোগ';
 protected static ?int $navigationSort = 35;
 public static function form(Schema $schema): Schema { return $schema->components([Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute','name')->required(),TextInput::make('title')->label('শিরোনাম')->required(),Textarea::make('body')->label('নোটিশ')->required(),Select::make('batch_id')->label('ব্যাচ (খালি = সবার জন্য)')->relationship('batch','name')->searchable(),Select::make('status')->label('অবস্থা')->options(['draft'=>'খসড়া','published'=>'প্রকাশিত'])->required(),DatePicker::make('expires_on')->label('মেয়াদ শেষ')] ); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('title')->label('শিরোনাম')->searchable(),TextColumn::make('batch.name')->label('ব্যাচ'),TextColumn::make('status')->label('অবস্থা')->badge(),TextColumn::make('created_at')->label('তারিখ')->date()])->recordActions([EditAction::make()->label('সম্পাদনা')]); }
 public static function getPages(): array { return ['index'=>Pages\ListNotices::route('/'),'create'=>Pages\CreateNotice::route('/create'),'edit'=>Pages\EditNotice::route('/{record}/edit')]; }
}
