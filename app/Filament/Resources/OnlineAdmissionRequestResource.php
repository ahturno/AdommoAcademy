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
use App\Filament\Resources\OnlineAdmissionRequestResource\Pages;
use App\Modules\Admission\Models\OnlineAdmissionRequest;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
class OnlineAdmissionRequestResource extends Resource {
 protected static ?string $model = OnlineAdmissionRequest::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';
 protected static string|\UnitEnum|null $navigationGroup = 'Admission Management';
 protected static ?string $navigationLabel = 'Online Admission Requests';
 protected static ?string $modelLabel = 'Online Admission Request';
 protected static ?string $pluralModelLabel = 'Online Admission Requests';
 protected static ?string $slug = 'online-admission-requests';
 protected static ?int $navigationSort = 44;
 public static function form(Schema $schema): Schema { return $schema->components([
  Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
  TextInput::make('applicant_name')->label('Applicant Name')->required()->maxLength(150),
  TextInput::make('phone')->label('Phone')->tel()->maxLength(30),
  TextInput::make('class_interest')->label('Class Interest')->maxLength(100),
  TextInput::make('guardian_phone')->label('Guardian Phone')->tel()->maxLength(30),
  Select::make('status')->label('Status')->options(OnlineAdmissionRequest::statusOptions())->required()->default('pending'),
  Textarea::make('note')->label('Note'),
 ]); }
 public static function table(Table $table): Table { return $table->columns([
  TextColumn::make('applicant_name')->label('Applicant Name')->searchable(),
  TextColumn::make('phone')->label('Phone')->searchable(),
  TextColumn::make('class_interest')->label('Class Interest'),
  TextColumn::make('guardian_phone')->label('Guardian Phone'),
  TextColumn::make('status')->label('Status')->badge(),
  TextColumn::make('created_at')->label('Requested At')->dateTime()->sortable(),
 ])->defaultSort('created_at','desc')->recordActions([
  Action::make('approve')->label('Approve')->color('success')->icon('heroicon-o-check')
   ->requiresConfirmation()
   ->visible(fn (OnlineAdmissionRequest $record) => $record->status === 'pending')
   ->action(function (OnlineAdmissionRequest $record) {
       $record->approve();
       Notification::make()->title('Admission request approved')->success()->send();
   }),
  Action::make('reject')->label('Reject')->color('danger')->icon('heroicon-o-x-mark')
   ->requiresConfirmation()
   ->visible(fn (OnlineAdmissionRequest $record) => $record->status === 'pending')
   ->action(function (OnlineAdmissionRequest $record) {
       $record->reject();
       Notification::make()->title('Admission request rejected')->danger()->send();
   }),
  EditAction::make()->label('Edit'),
 ]); }
 public static function getPages(): array { return ['index'=>Pages\ListOnlineAdmissionRequests::route('/'),'create'=>Pages\CreateOnlineAdmissionRequest::route('/create'),'edit'=>Pages\EditOnlineAdmissionRequest::route('/{record}/edit')]; }
}
