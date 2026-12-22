<?php

namespace App\Filament\Resources;

use App\Enums\AccountTransactionDirection;
use App\Filament\Resources\AccountTransactionResource\Pages;
use App\Modules\Fee\Models\AccountTransaction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Account ledger — read-only, cannot be edited or deleted manually (ERD 84) */
class AccountTransactionResource extends Resource
{
    protected static ?string $model = AccountTransaction::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'Account Transaction';

    protected static ?string $pluralModelLabel = 'Account Transactions';

    protected static ?string $navigationLabel = 'Account Transactions';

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
                TextColumn::make('transaction_date')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('paymentAccount.name')->label('Account'),
                TextColumn::make('direction')->label('In/Out')->badge()
                    ->color(fn ($state) => $state === AccountTransactionDirection::In ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('amount')->label('Amount (Tk)')->money('BDT'),
                TextColumn::make('balance_after')->label('Balance After (Tk)')->money('BDT'),
                TextColumn::make('description')->label('Description')->searchable()->wrap(),
            ])
            ->filters([
                SelectFilter::make('direction')->label('In/Out')->options(AccountTransactionDirection::options()),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAccountTransactions::route('/'),
        ];
    }
}
