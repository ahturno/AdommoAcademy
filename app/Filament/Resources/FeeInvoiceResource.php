<?php

namespace App\Filament\Resources;

use App\Enums\FeeInvoiceStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\FeeInvoiceResource\Pages;
use App\Modules\Fee\Models\FeeCategory;
use App\Modules\Fee\Models\FeeInvoice;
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

class FeeInvoiceResource extends Resource
{
    protected static ?string $model = FeeInvoice::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Fee Invoice';

    protected static ?string $pluralModelLabel = 'Fee Invoices';

    protected static ?string $navigationLabel = 'Due List';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('student_id')->label('Student')->relationship('student', 'name_en')->required()->searchable()->preload(),
            Select::make('fee_category_id')->label('Fee Category')->options(
                fn () => FeeCategory::query()->pluck('name', 'id')
            )->required()->preload(),
            TextInput::make('amount')->label('Amount (Tk)')->numeric()->required()->minValue(1),
            TextInput::make('discount_amount')->label('Discount (Tk)')->numeric()->default(0)->minValue(0),
            TextInput::make('billing_month')->label('Month (YYYY-MM, for monthly fee)')->placeholder(now()->format('Y-m'))->maxLength(7),
            DatePicker::make('due_date')->label('Due Date')->default(now()->addDays(10)),
            Textarea::make('notes')->label('Notes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')->label('Invoice No.')->searchable()->sortable(),
                TextColumn::make('student.name_en')->label('Student')->searchable(),
                TextColumn::make('billing_month')->label('Month')->placeholder('—')->sortable(),
                TextColumn::make('total_amount')->label('Total (Tk)')->money('BDT'),
                TextColumn::make('paid_amount')->label('Paid (Tk)')->money('BDT'),
                TextColumn::make('due_amount')->label('Due (Tk)')->money('BDT')->sortable()
                    ->color(fn (FeeInvoice $record) => (float) $record->due_amount > 0 ? 'danger' : 'success'),
                TextColumn::make('due_date')->label('End Date')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => match ($state) {
                        FeeInvoiceStatus::Paid => 'success',
                        FeeInvoiceStatus::PartiallyPaid => 'warning',
                        FeeInvoiceStatus::Unpaid => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(FeeInvoiceStatus::options()),
                SelectFilter::make('billing_month')->label('Month')
                    ->options(fn () => FeeInvoice::query()->whereNotNull('billing_month')
                        ->distinct()->orderByDesc('billing_month')->pluck('billing_month', 'billing_month')),
            ])
            ->defaultSort('due_date')
            ->recordActions([
                Action::make('receivePayment')
                    ->label('Receive Payment')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (FeeInvoice $record) => (float) $record->due_amount > 0 && $record->status !== FeeInvoiceStatus::Cancelled)
                    ->schema([
                        TextInput::make('amount')->label('Payment Amount (Tk)')->numeric()->required()->minValue(1)
                            ->default(fn (FeeInvoice $record) => (float) $record->due_amount)
                            ->helperText(fn (FeeInvoice $record) => "Due on this bill: Tk {$record->due_amount}; paying less will be recorded as a partial payment."),
                        Select::make('payment_account_id')->label('Deposit Account')->required()
                            ->options(fn (FeeInvoice $record) => PaymentAccount::withoutGlobalScopes()
                                ->where('institute_id', $record->institute_id)->where('status', 'active')
                                ->pluck('name', 'id')),
                        Select::make('method')->label('Method')->options(PaymentMethod::options())->default('cash')->required(),
                        TextInput::make('transaction_reference')->label('TrxID / Reference (for bKash)')->maxLength(100),
                        Toggle::make('send_sms')->label('Send receipt SMS to guardian (queue)')->default(true),
                    ])
                    ->action(function (FeeInvoice $record, array $data) {
                        try {
                            $account = PaymentAccount::withoutGlobalScopes()->findOrFail($data['payment_account_id']);
                            $result = app(FeeService::class)->receivePayment(
                                $record->student, (float) $data['amount'], $account,
                                PaymentMethod::from($data['method']),
                                [
                                    'transaction_reference' => $data['transaction_reference'] ?? null,
                                    'received_by' => auth()->id(),
                                    'send_sms' => (bool) ($data['send_sms'] ?? true),
                                    'invoice_ids' => [$record->id],
                                ],
                            );
                            Notification::make()
                                ->title("Payment received — receipt {$result['payment']->receipt_number}")
                                ->body($result['warnings'] ? implode(' ', $result['warnings']) : ($result['sms_queued'] ? 'Receipt SMS has been queued.' : null))
                                ->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('applyDiscount')
                    ->label('Discount/Waiver')
                    ->icon('heroicon-o-receipt-percent')
                    ->visible(fn (FeeInvoice $record) => (float) $record->due_amount > 0 && $record->status !== FeeInvoiceStatus::Cancelled)
                    ->schema([
                        TextInput::make('amount')->label('Discount Amount (Tk)')->numeric()->required()->minValue(1)
                            ->default(fn (FeeInvoice $record) => (float) $record->due_amount)
                            ->helperText('Entering the full due amount will waive it completely.'),
                        TextInput::make('reason')->label('Reason')->maxLength(255),
                    ])
                    ->action(function (FeeInvoice $record, array $data) {
                        try {
                            app(FeeService::class)->applyDiscount($record, (float) $data['amount'], $data['reason'] ?? null);
                            Notification::make()->title('Discount/waiver applied')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('cancelInvoice')
                    ->label('Cancelled')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Cancel this invoice?')
                    ->visible(fn (FeeInvoice $record) => (float) $record->paid_amount <= 0 && $record->status !== FeeInvoiceStatus::Cancelled)
                    ->action(function (FeeInvoice $record) {
                        try {
                            app(FeeService::class)->cancelInvoice($record);
                            Notification::make()->title('Invoice cancelled')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFeeInvoices::route('/'),
            'create' => Pages\CreateFeeInvoice::route('/create'),
        ];
    }
}
