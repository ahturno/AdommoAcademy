<?php

namespace App\Filament\Resources;

use App\Enums\FeePaymentStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\FeePaymentResource\Pages;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Fee\Models\PaymentAccount;
use App\Modules\Fee\Services\FeeService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FeePaymentResource extends Resource
{
    protected static ?string $model = FeePayment::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Fee Payment';

    protected static ?string $pluralModelLabel = 'Fee Payments';

    protected static ?string $navigationLabel = 'Receive Student Fee';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('student_id')->label('Student')->relationship('student', 'name_en')->required()->searchable()->preload()
                ->helperText('The amount will be applied to the oldest due bill first; partial payments are allowed.'),
            TextInput::make('amount')->label('Payment Amount (Tk)')->numeric()->required()->minValue(1),
            Select::make('payment_account_id')->label('Deposit Account')->required()
                ->options(fn () => PaymentAccount::query()->where('status', 'active')->pluck('name', 'id')),
            Select::make('method')->label('Method')->options(PaymentMethod::options())->default('cash')->required(),
            TextInput::make('transaction_reference')->label('TrxID / Reference (for bKash)')->maxLength(100),
            DatePicker::make('paid_on')->label('Payment Date')->default(now())->required(),
            Toggle::make('send_sms')->label('Send receipt SMS to guardian (queue)')->default(true),
            Textarea::make('notes')->label('Notes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('receipt_number')->label('Receipt No.')->searchable()->sortable(),
                TextColumn::make('student.name_en')->label('Student')->searchable(),
                TextColumn::make('amount')->label('Amount (Tk)')->money('BDT')->sortable(),
                TextColumn::make('method')->label('Method')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('paymentAccount.name')->label('Account'),
                TextColumn::make('paid_on')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => $state === FeePaymentStatus::Completed ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(FeePaymentStatus::options()),
                SelectFilter::make('method')->label('Method')->options(PaymentMethod::options()),
            ])
            ->defaultSort('paid_on', 'desc')
            ->recordActions([
                Action::make('downloadReceipt')
                    ->label('Download Receipt')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->url(fn (FeePayment $record) => route('documents.fee-receipt', $record->id))
                    ->openUrlInNewTab(),
                Action::make('cancelPayment')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Cancel this payment?')
                    ->modalDescription('The due amount will be restored and a reverse ledger entry will be posted to the account. The old receipt will not be deleted.')
                    ->schema([TextInput::make('reason')->label('Cancellation Reason')->maxLength(255)])
                    ->visible(fn (FeePayment $record) => $record->status === FeePaymentStatus::Completed)
                    ->action(function (FeePayment $record, array $data) {
                        try {
                            app(FeeService::class)->cancelPayment($record, $data['reason'] ?? null, auth()->user());
                            Notification::make()->title('Payment cancelled, the due amount has been restored')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFeePayments::route('/'),
            'create' => Pages\CreateFeePayment::route('/create'),
        ];
    }
}
