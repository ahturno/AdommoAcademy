<?php

namespace App\Filament\Resources;

use App\Enums\SmsWalletTransactionStatus;
use App\Enums\SmsWalletTransactionType;
use App\Filament\Resources\SmsWalletTransactionResource\Pages;
use App\Modules\Sms\Models\SmsWalletTransaction;
use App\Modules\Sms\Services\SmsService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** SMS credit ledger — pending balance-add এখান থেকে অনুমোদন/প্রত্যাখ্যান */
class SmsWalletTransactionResource extends Resource
{
    protected static ?string $model = SmsWalletTransaction::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    protected static string|\UnitEnum|null $navigationGroup = 'SMS';

    protected static ?int $navigationSort = 22;

    protected static ?string $modelLabel = 'SMS লেজার';

    protected static ?string $pluralModelLabel = 'SMS লেজার';

    protected static ?string $navigationLabel = 'SMS লেজার ও অনুমোদন';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('সময়')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('type')->label('ধরন')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('credits')->label('credit')
                    ->formatStateUsing(fn ($state) => ($state > 0 ? '+' : '').$state)
                    ->color(fn ($state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('balance_after')->label('পরের ব্যালেন্স'),
                TextColumn::make('amount_paid')->label('টাকা (৳)')->money('BDT')->placeholder('—'),
                TextColumn::make('transaction_reference')->label('রেফারেন্স')->placeholder('—')->searchable(),
                TextColumn::make('status')->label('অবস্থা')->badge()
                    ->color(fn ($state) => match ($state) {
                        SmsWalletTransactionStatus::Completed => 'success',
                        SmsWalletTransactionStatus::Pending => 'warning',
                        default => 'danger',
                    })
                    ->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('notes')->label('নোট')->limit(40)->wrap(),
            ])
            ->filters([
                SelectFilter::make('status')->label('অবস্থা')->options(SmsWalletTransactionStatus::options()),
                SelectFilter::make('type')->label('ধরন')->options(SmsWalletTransactionType::options()),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('approve')
                    ->label('অনুমোদন করুন')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('ব্যালেন্স যোগ অনুমোদন করবেন?')
                    ->modalDescription(fn (SmsWalletTransaction $record) => "{$record->credits} credit wallet-এ যোগ হবে।")
                    ->visible(fn (SmsWalletTransaction $record) => $record->status === SmsWalletTransactionStatus::Pending)
                    ->action(function (SmsWalletTransaction $record) {
                        try {
                            app(SmsService::class)->approveBalanceAdd($record, auth()->user());
                            Notification::make()->title('অনুমোদন হয়েছে — ব্যালেন্স যোগ হয়েছে')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->label('প্রত্যাখ্যান')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->schema([TextInput::make('reason')->label('কারণ')->maxLength(255)])
                    ->visible(fn (SmsWalletTransaction $record) => $record->status === SmsWalletTransactionStatus::Pending)
                    ->action(function (SmsWalletTransaction $record, array $data) {
                        try {
                            app(SmsService::class)->rejectBalanceAdd($record, auth()->user(), $data['reason'] ?? null);
                            Notification::make()->title('অনুরোধ প্রত্যাখ্যান করা হয়েছে')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSmsWalletTransactions::route('/'),
        ];
    }
}
