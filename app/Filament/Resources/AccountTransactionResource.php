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

/** টাকার ledger — শুধু দেখা যাবে, হাতে বদলানো/মোছা যাবে না (ERD 84) */
class AccountTransactionResource extends Resource
{
    protected static ?string $model = AccountTransaction::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|\UnitEnum|null $navigationGroup = 'ফি ও হিসাব';

    protected static ?int $navigationSort = 15;

    protected static ?string $modelLabel = 'টাকার লেজার';

    protected static ?string $pluralModelLabel = 'টাকার লেজার';

    protected static ?string $navigationLabel = 'টাকার লেজার';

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
                TextColumn::make('transaction_date')->label('তারিখ')->date('d/m/Y')->sortable(),
                TextColumn::make('paymentAccount.name')->label('হিসাব'),
                TextColumn::make('direction')->label('জমা/বের')->badge()
                    ->color(fn ($state) => $state === AccountTransactionDirection::In ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('amount')->label('পরিমাণ (৳)')->money('BDT'),
                TextColumn::make('balance_after')->label('পরের ব্যালেন্স (৳)')->money('BDT'),
                TextColumn::make('description')->label('বিবরণ')->searchable()->wrap(),
            ])
            ->filters([
                SelectFilter::make('direction')->label('জমা/বের')->options(AccountTransactionDirection::options()),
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
