<?php

namespace App\Filament\Resources;

use App\Enums\FeePaymentStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\FeePaymentResource\Pages;
use App\Modules\Admission\Models\Student;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Fee\Models\PaymentAccount;
use App\Modules\Fee\Services\FeeService;
use App\Support\TenantContext;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FeePaymentResource extends Resource
{
    protected static ?string $model = FeePayment::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Fee Payment';

    protected static ?string $pluralModelLabel = 'Fee Payments';

    protected static ?string $navigationLabel = 'Receive Student Fee';

    /** Outstanding due per student of the current tenant: [student_id => due]. */
    private static function dueByStudent(): array
    {
        return FeeInvoice::withoutGlobalScopes()
            ->where('institute_id', TenantContext::resolveId() ?? 0)
            ->due()
            ->groupBy('student_id')
            ->selectRaw('student_id, SUM(due_amount) as total_due')
            ->pluck('total_due', 'student_id')
            ->map(fn ($due) => (float) $due)
            ->all();
    }

    /** Student options labelled with the due amount, optionally narrowed to one branch. */
    private static function studentOptions(?int $branchId = null): array
    {
        $dues = self::dueByStudent();

        return Student::withoutGlobalScopes()
            ->where('institute_id', TenantContext::resolveId() ?? 0)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'student_code'])
            ->mapWithKeys(fn (Student $student) => [
                $student->id => $student->name_en.' ('.$student->student_code.') — Due Tk '
                    .number_format($dues[$student->id] ?? 0, 0),
            ])
            ->all();
    }

    /** Shared by the create page and the "Receive Fee" header action. */
    private static function receiveFeeSchema(): array
    {
        return [
            // Branch only narrows the student list; it is not stored on the payment
            // (FeeService takes the branch from the student). No institute select.
            Select::make('branch_filter')->label('Branch (to narrow the student list)')
                ->options(fn () => \App\Modules\Academic\Models\Branch::withoutGlobalScopes()
                    ->where('institute_id', TenantContext::resolveId() ?? 0)
                    ->orderBy('name')->pluck('name', 'id'))
                ->searchable()->live()->dehydrated(false),
            Select::make('student_id')->label('Student')->required()->searchable()->live()
                ->options(fn (Get $get) => self::studentOptions(
                    $get('branch_filter') ? (int) $get('branch_filter') : null,
                ))
                ->helperText('The amount will be applied to the oldest due bill first; partial payments are allowed.'),
            Placeholder::make('student_due')->label('Total Due')
                ->content(function (Get $get) {
                    $studentId = $get('student_id');
                    if (! $studentId) {
                        return 'Select a student to see the total due.';
                    }
                    $due = (float) FeeInvoice::withoutGlobalScopes()
                        ->where('institute_id', TenantContext::resolveId() ?? 0)
                        ->where('student_id', $studentId)->due()->sum('due_amount');
                    $amount = (float) ($get('amount') ?? 0);
                    $text = 'Tk '.number_format($due, 0);
                    if ($amount > 0) {
                        $text .= ' — after this payment: Tk '.number_format(max(0, $due - $amount), 0);
                    }

                    return $text;
                }),
            TextInput::make('amount')->label('Payment Amount (Tk)')->numeric()->required()
                ->minValue(1)->live(onBlur: true),
            Select::make('payment_account_id')->label('Deposit Account')->required()
                ->options(fn () => PaymentAccount::withoutGlobalScopes()
                    ->where('institute_id', TenantContext::resolveId() ?? 0)
                    ->where('status', 'active')->orderBy('name')->pluck('name', 'id')),
            Select::make('method')->label('Method')->options(PaymentMethod::options())
                ->default(PaymentMethod::Cash->value)->required()->live(),
            TextInput::make('transaction_reference')->label('TrxID / Reference')
                ->maxLength(100)
                ->helperText('For bKash/Nagad/bank payments; leave empty for cash.')
                ->required(fn (Get $get) => in_array($get('method'), ['bkash', 'nagad', 'rocket', 'bank'], true)),
            DatePicker::make('paid_on')->label('Payment Date')->default(now())->required()
                ->maxDate(now()),
            // Status is set by FeeService (Completed, or Cancelled via the Cancel
            // action) — shown here so the workflow is clear, not edited by hand.
            TextInput::make('status')->label('Status')
                ->default(FeePaymentStatus::Completed->label())
                ->disabled()->dehydrated(false),
            Toggle::make('send_sms')->label('Send receipt SMS to guardian (queue)')->default(true),
            Textarea::make('notes')->label('Notes')->rows(2),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(self::receiveFeeSchema());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('receipt_number')->label('Receipt No.')->searchable()->sortable(),
                TextColumn::make('student.name_en')->label('Student')->searchable()
                    ->description(fn (FeePayment $record) => $record->student?->student_code),
                TextColumn::make('branch.name')->label('Branch')->placeholder('—')->toggleable(),
                TextColumn::make('amount')->label('Amount (Tk)')->money('BDT')->sortable(),
                TextColumn::make('method')->label('Method')->badge()
                    ->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('transaction_reference')->label('TrxID / Reference')
                    ->searchable()->placeholder('—')->toggleable(),
                TextColumn::make('paymentAccount.name')->label('Account')->placeholder('—'),
                TextColumn::make('paid_on')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => $state === FeePaymentStatus::Completed ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('notes')->label('Notes')->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(FeePaymentStatus::options()),
                SelectFilter::make('method')->label('Method')->options(PaymentMethod::options()),
                SelectFilter::make('branch_id')->label('Branch')
                    ->relationship('branch', 'name', modifyQueryUsing: fn ($query) => $query
                        ->where('institute_id', TenantContext::resolveId() ?? 0)),
                Filter::make('paid_on')->label('Payment Date')
                    ->schema([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('paid_on', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('paid_on', '<=', $date))),
            ])
            ->defaultSort('paid_on', 'desc')
            ->headerActions([
                Action::make('receiveFee')
                    ->label('Receive Fee')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->schema(self::receiveFeeSchema())
                    ->action(function (array $data) {
                        $instituteId = TenantContext::resolveId() ?? 0;
                        $student = Student::withoutGlobalScopes()
                            ->where('institute_id', $instituteId)->find($data['student_id'] ?? null);
                        $account = PaymentAccount::withoutGlobalScopes()
                            ->where('institute_id', $instituteId)->find($data['payment_account_id'] ?? null);
                        if (! $student || ! $account) {
                            Notification::make()->title('Student or account not found for this institute.')->danger()->send();

                            return;
                        }
                        try {
                            $result = app(FeeService::class)->receivePayment(
                                $student, (float) $data['amount'], $account,
                                PaymentMethod::from($data['method']),
                                [
                                    'paid_on' => $data['paid_on'],
                                    'transaction_reference' => $data['transaction_reference'] ?? null,
                                    'received_by' => auth()->id(),
                                    'notes' => $data['notes'] ?? null,
                                    'send_sms' => (bool) ($data['send_sms'] ?? true),
                                ],
                            );
                            Notification::make()
                                ->title('Fee received — receipt no. '.$result['payment']->receipt_number)
                                ->body($result['warnings'] ? implode(' ', $result['warnings']) : null)
                                ->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->recordActions([
                Action::make('downloadReceipt')
                    ->label('Download Receipt')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->url(fn (FeePayment $record) => route('documents.fee-receipt', $record->id))
                    ->openUrlInNewTab(),
                Action::make('printReceipt')
                    ->label('Print Receipt')
                    ->icon('heroicon-o-printer')
                    ->url(fn (FeePayment $record) => route('documents.fee-receipt', $record->id).'?print=1')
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
