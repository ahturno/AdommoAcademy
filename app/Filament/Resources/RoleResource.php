<?php
namespace App\Filament\Resources;
use App\Filament\Resources\RoleResource\Pages;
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
class RoleResource extends Resource {
 protected static ?string $model = \App\Modules\Platform\Models\Role::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
 protected static string|\UnitEnum|null $navigationGroup = 'Roles & Permissions';
 protected static ?int $navigationSort = 1;
 protected static ?string $navigationLabel = 'Roles';
 protected static ?string $pluralModelLabel = 'Roles';
 protected static ?string $modelLabel = 'Role';
 public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),TextInput::make('name')->label('Role Name')->required(),TextInput::make('slug')->label('Slug')->required(),Select::make('permissions')->label('Permissions')->relationship('permissions','name')->multiple()->preload()]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')->label('Role')->searchable(),TextColumn::make('slug')->label('Slug'),TextColumn::make('permissions_count')->label('Permission')->counts('permissions')])->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListRoles::route('/'),'create'=>Pages\CreateRole::route('/create'),'edit'=>Pages\EditRole::route('/{record}/edit')]; }
}
