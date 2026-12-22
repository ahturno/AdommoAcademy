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

    protected static string|\UnitEnum|null $navigationGroup = 'ফি ও হিসাব';

    protected static ?int $navigationSort = 13;

    protected static ?string $modelLabel = 'ফি বিল (invoice)';

    protected static ?string $pluralModelLabel = 'ফি বিল ও বকেয়া';

    protected static ?string $navigationLabel = 'ফি বিল ও বকেয়া';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('student_id')->label('শিক্ষার্থী')->relationship('student', 'name_en')->required()->searchable()->preload(),
            Select::make('fee_category_id')->label('ফি খাত')->options(
                fn () => FeeCategory::query()->pluck('name', 'id')
            )->required()->preload(),
            TextInput::make('amount')->label('টাকার পরিমাণ (৳)')->numeric()->required()->minValue(1),
            TextInput::make('discount_amount')->label('ছাড় (৳)')->numeric()->default(0)->minValue(0),
            TextInput::make('billing_month')->label('মাস (YYYY-MM, মাসিক ফি হলে)')->placeholder(now()->format('Y-m'))->maxLength(7),
            DatePicker::make('due_date')->label('পরিশোধের শেষ তারিখ')->default(now()->addDays(10)),
            Textarea::make('notes')->label('নোট'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')->label('বিল নং')->searchable()->sortable(),
                TextColumn::make('student.name_en')->label('শিক্ষার্থী')->searchable(),
                TextColumn::make('billing_month')->label('মাস')->placeholder('—')->sortable(),
                TextColumn::make('total_amount')->label('মোট (৳)')->money('BDT'),
                TextColumn::make('paid_amount')->label('জমা (৳)')->money('BDT'),
                TextColumn::make('due_amount')->label('বকেয়া (৳)')->money('BDT')->sortable()
                    ->color(fn (FeeInvoice $record) => (float) $record->due_amount > 0 ? 'danger' : 'success'),
                TextColumn::make('due_date')->label('শেষ তারিখ')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->label('অবস্থা')->badge()
                    ->color(fn ($state) => match ($state) {
                        FeeInvoiceStatus::Paid => 'success',
                        FeeInvoiceStatus::PartiallyPaid => 'warning',
                        FeeInvoiceStatus::Unpaid => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->filters([
                SelectFilter::make('status')->label('অবস্থা')->options(FeeInvoiceStatus::options()),
                SelectFilter::make('billing_month')->label('মাস')
                    ->options(fn () => FeeInvoice::query()->whereNotNull('billing_month')
                        ->distinct()->orderByDesc('billing_month')->pluck('billing_month', 'billing_month')),
            ])
            ->defaultSort('due_date')
            ->recordActions([
                Action::make('receivePayment')
                    ->label('পেমেন্ট নিন')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (FeeInvoice $record) => (float) $record->due_amount > 0 && $record->status !== FeeInvoiceStatus::Cancelled)
                    ->schema([
                        TextInput::make('amount')->label('জমার পরিমাণ (৳)')->numeric()->required()->minValue(1)
                            ->default(fn (FeeInvoice $record) => (float) $record->due_amount)
                            ->helperText(fn (FeeInvoice $record) => "এই বিলে বকেয়া {$record->due_amount} টাকা; কম দিলে আংশিক জমা হবে।"),
                        Select::make('payment_account_id')->label('কোন হিসাবে জমা')->required()
                            ->options(fn (FeeInvoice $record) => PaymentAccount::withoutGlobalScopes()
                                ->where('institute_id', $record->institute_id)->where('status', 'active')
                                ->pluck('name', 'id')),
                        Select::make('method')->label('মাধ্যম')->options(PaymentMethod::options())->default('cash')->required(),
                        TextInput::make('transaction_reference')->label('TrxID / রেফারেন্স (বিকাশ হলে)')->maxLength(100),
                        Toggle::make('send_sms')->label('অভিভাবককে রসিদ SMS পাঠান (queue)')->default(true),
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
                                ->title("পেমেন্ট জমা হয়েছে — রসিদ {$result['payment']->receipt_number}")
                                ->body($result['warnings'] ? implode(' ', $result['warnings']) : ($result['sms_queued'] ? 'রসিদ SMS queue হয়েছে।' : null))
                                ->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('applyDiscount')
                    ->label('ছাড়/মওকুফ')
                    ->icon('heroicon-o-receipt-percent')
                    ->visible(fn (FeeInvoice $record) => (float) $record->due_amount > 0 && $record->status !== FeeInvoiceStatus::Cancelled)
                    ->schema([
                        TextInput::make('amount')->label('ছাড়ের পরিমাণ (৳)')->numeric()->required()->minValue(1)
                            ->default(fn (FeeInvoice $record) => (float) $record->due_amount)
                            ->helperText('পুরো বকেয়া দিলে সম্পূর্ণ মওকুফ হবে।'),
                        TextInput::make('reason')->label('কারণ')->maxLength(255),
                    ])
                    ->action(function (FeeInvoice $record, array $data) {
                        try {
                            app(FeeService::class)->applyDiscount($record, (float) $data['amount'], $data['reason'] ?? null);
                            Notification::make()->title('ছাড়/মওকুফ দেওয়া হয়েছে')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('cancelInvoice')
                    ->label('বাতিল')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('বিলটি বাতিল করবেন?')
                    ->visible(fn (FeeInvoice $record) => (float) $record->paid_amount <= 0 && $record->status !== FeeInvoiceStatus::Cancelled)
                    ->action(function (FeeInvoice $record) {
                        try {
                            app(FeeService::class)->cancelInvoice($record);
                            Notification::make()->title('বিল বাতিল হয়েছে')->success()->send();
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
