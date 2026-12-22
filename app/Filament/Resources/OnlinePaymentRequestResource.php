<?php
namespace App\Filament\Resources;
use App\Filament\Resources\OnlinePaymentRequestResource\Pages;
use App\Modules\Fee\Models\OnlinePaymentRequest;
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

class OnlinePaymentRequestResource extends Resource {
    protected static ?string $model = OnlinePaymentRequest::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';
    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';
    protected static ?int $navigationSort = 7;
    protected static ?string $navigationLabel = 'Online Payment Requests';
    public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),Select::make('student_id')->label('Student')->relationship('student','name_en')->required()->searchable()->preload(),TextInput::make('amount')->label('Amount')->numeric()->required()->prefix('Tk '),Select::make('method')->label('Method')->options(['bkash'=>'bKash','nagad'=>'Nagad','rocket'=>'Rocket','bank'=>'Bank'])->default('bkash'),TextInput::make('transaction_id')->label('Transaction ID'),TextInput::make('sender_phone')->label('Sender Phone'),Select::make('status')->label('Status')->options(['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'])->default('pending'),Textarea::make('note')->label('Note')]); }
    public static function table(Table $table): Table {
        return $table->columns([TextColumn::make('student.name_en')->label('Student')->searchable(),TextColumn::make('amount')->label('Amount')->money('BDT'),TextColumn::make('method')->label('Method'),TextColumn::make('transaction_id')->label('Transaction ID')->searchable(),TextColumn::make('status')->label('Status')->badge()])->recordActions([EditAction::make()->label('Edit')]);
    }
    public static function getPages(): array {
        return ['index'=>Pages\ListRecordsPage::route('/'),'create'=>Pages\CreateRecordPage::route('/create'),'edit'=>Pages\EditRecordPage::route('/{record}/edit')];
    }
}
