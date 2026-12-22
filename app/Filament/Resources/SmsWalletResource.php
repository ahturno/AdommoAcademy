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

    protected static ?int $navigationSort = 21;

    protected static ?string $modelLabel = 'SMS ওয়ালেট';

    protected static ?string $pluralModelLabel = 'SMS ওয়ালেট';

    protected static ?string $navigationLabel = 'SMS ওয়ালেট ও ব্যালেন্স';

    public static function canCreate(): bool
    {
        return false; // এক institute-এর একটাই wallet, service দিয়ে তৈরি হয়
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('balance_credits')->label('বর্তমান ব্যালেন্স (credit)')->numeric()->disabled()->dehydrated(false)
                ->helperText('ব্যালেন্স সরাসরি বদলানো যায় না — balance add অনুমোদন বা সমন্বয় দিয়ে বদলাবে, ledger-এ হিসাব থাকবে।'),
            TextInput::make('low_balance_threshold')->label('কম ব্যালেন্স সতর্কতা (credit)')->numeric()->minValue(0),
            Select::make('status')->label('অবস্থা')->options(SmsWalletStatus::options())->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('institute.name')->label('প্রতিষ্ঠান'),
                TextColumn::make('balance_credits')->label('ব্যালেন্স (credit)')->sortable()
                    ->badge()
                    ->color(fn (SmsWallet $record) => $record->isLowBalance() ? 'danger' : 'success'),
                TextColumn::make('total_purchased_credits')->label('মোট কেনা'),
                TextColumn::make('total_used_credits')->label('মোট ব্যবহৃত'),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                Action::make('requestBalanceAdd')
                    ->label('ব্যালেন্স যোগের অনুরোধ')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->schema([
                        TextInput::make('credits')->label('কত credit')->numeric()->required()->minValue(1),
                        TextInput::make('amount_paid')->label('টাকা দেওয়া হয়েছে (৳)')->numeric()->minValue(0),
                        Select::make('payment_method')->label('মাধ্যম')->options(PaymentMethod::options())->default('bkash'),
                        TextInput::make('transaction_reference')->label('TrxID / রেফারেন্স')->maxLength(100),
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
                                ->title('অনুরোধ জমা হয়েছে — অনুমোদন হলে ব্যালেন্স যোগ হবে')
                                ->body('SMS লেজার পেজ থেকে অনুমোদন করুন।')
                                ->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('adjustCredits')
                    ->label('বোনাস/সমন্বয়')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->schema([
                        TextInput::make('credits')->label('credit (+ যোগ / − বিয়োগ)')->numeric()->required(),
                        TextInput::make('notes')->label('কারণ')->maxLength(255),
                    ])
                    ->action(function (SmsWallet $record, array $data) {
                        try {
                            app(SmsService::class)->adjustCredits(
                                Institute::findOrFail($record->institute_id),
                                (int) $data['credits'],
                                SmsWalletTransactionType::Adjustment,
                                $data['notes'] ?? null,
                            );
                            Notification::make()->title('সমন্বয় হয়েছে, ledger-এ হিসাব আছে')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make()->label('সেটিংস'),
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
