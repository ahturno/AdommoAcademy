<?php

namespace App\Filament\Resources;

use App\Enums\PaymentMethod;
use App\Enums\SmsWalletStatus;
use App\Enums\SmsWalletTransactionType;
use App\Filament\Resources\SmsWalletResource\Pages;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Models\SmsWallet;
use App\Modules\Sms\Services\SmsService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SmsWalletResource extends Resource
{
    protected static ?string $model = SmsWallet::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|\UnitEnum|null $navigationGroup = 'SMS';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'SMS Wallet';

    protected static ?string $pluralModelLabel = 'SMS Wallets';

    protected static ?string $navigationLabel = 'SMS Wallet';

    public static function canCreate(): bool
    {
        return false; // one wallet per institute, created by the service
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('balance_credits')->label('Current Balance (credits)')->numeric()->disabled()->dehydrated(false)
                ->helperText('The balance cannot be changed directly — it changes through an approved balance addition or an adjustment, recorded in the ledger.'),
            TextInput::make('low_balance_threshold')->label('Low Balance Alert (credits)')->numeric()->minValue(0),
            Select::make('status')->label('Status')->options(SmsWalletStatus::options())->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('institute.name')->label('Institute'),
                TextColumn::make('balance_credits')->label('Balance (credits)')->sortable()
                    ->badge()
                    ->color(fn (SmsWallet $record) => $record->isLowBalance() ? 'danger' : 'success'),
                TextColumn::make('total_purchased_credits')->label('Total Purchased'),
                TextColumn::make('total_used_credits')->label('Total Used'),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                Action::make('requestBalanceAdd')
                    ->label('Request Balance Addition')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->schema([
                        TextInput::make('credits')->label('Credits')->numeric()->required()->minValue(1),
                        TextInput::make('amount_paid')->label('Amount Paid (Tk)')->numeric()->minValue(0),
                        Select::make('payment_method')->label('Method')->options(PaymentMethod::options())->default('bkash'),
                        TextInput::make('transaction_reference')->label('TrxID / Reference')->maxLength(100),
                    ])
                    ->action(function (SmsWallet $record, array $data) {
                        try {
                            app(SmsService::class)->requestBalanceAdd(
                                Institute::findOrFail($record->institute_id),
                                (int) $data['credits'],
                                isset($data['amount_paid']) ? (float) $data['amount_paid'] : null,
                                isset($data['payment_method']) ? PaymentMethod::from($data['payment_method']) : null,
                                $data['transaction_reference'] ?? null,
                            );
                            Notification::make()
                                ->title('Request submitted — balance will be added after approval')
                                ->body('Approve it from the SMS Ledger page.')
                                ->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('adjustCredits')
                    ->label('Bonus/Adjustment')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->schema([
                        TextInput::make('credits')->label('Credits (+ add / - deduct)')->numeric()->required(),
                        TextInput::make('notes')->label('Reason')->maxLength(255),
                    ])
                    ->action(function (SmsWallet $record, array $data) {
                        try {
                            app(SmsService::class)->adjustCredits(
                                Institute::findOrFail($record->institute_id),
                                (int) $data['credits'],
                                SmsWalletTransactionType::Adjustment,
                                $data['notes'] ?? null,
                            );
                            Notification::make()->title('Adjustment applied and recorded in the ledger')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make()->label('Settings'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSmsWallets::route('/'),
            'edit' => Pages\EditSmsWallet::route('/{record}/edit'),
        ];
    }
}
