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

/** SMS credit ledger — approve/reject pending balance additions here */
class SmsWalletTransactionResource extends Resource
{
    protected static ?string $model = SmsWalletTransaction::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    protected static string|\UnitEnum|null $navigationGroup = 'SMS';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'SMS Ledger Entry';

    protected static ?string $pluralModelLabel = 'SMS Ledger';

    protected static ?string $navigationLabel = 'SMS Ledger';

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
                TextColumn::make('created_at')->label('Time')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('type')->label('Type')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('credits')->label('Credits')
                    ->formatStateUsing(fn ($state) => ($state > 0 ? '+' : '').$state)
                    ->color(fn ($state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('balance_after')->label('Balance After'),
                TextColumn::make('amount_paid')->label('Amount (Tk)')->money('BDT')->placeholder('—'),
                TextColumn::make('transaction_reference')->label('Reference')->placeholder('—')->searchable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => match ($state) {
                        SmsWalletTransactionStatus::Completed => 'success',
                        SmsWalletTransactionStatus::Pending => 'warning',
                        default => 'danger',
                    })
                    ->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('notes')->label('Notes')->limit(40)->wrap(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(SmsWalletTransactionStatus::options()),
                SelectFilter::make('type')->label('Type')->options(SmsWalletTransactionType::options()),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve this balance addition?')
                    ->modalDescription(fn (SmsWalletTransaction $record) => "{$record->credits} credits will be added to the wallet.")
                    ->visible(fn (SmsWalletTransaction $record) => $record->status === SmsWalletTransactionStatus::Pending)
                    ->action(function (SmsWalletTransaction $record) {
                        try {
                            app(SmsService::class)->approveBalanceAdd($record, auth()->user());
                            Notification::make()->title('Approved — balance added')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->schema([TextInput::make('reason')->label('Reason')->maxLength(255)])
                    ->visible(fn (SmsWalletTransaction $record) => $record->status === SmsWalletTransactionStatus::Pending)
                    ->action(function (SmsWalletTransaction $record, array $data) {
                        try {
                            app(SmsService::class)->rejectBalanceAdd($record, auth()->user(), $data['reason'] ?? null);
                            Notification::make()->title('Request rejected')->success()->send();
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
