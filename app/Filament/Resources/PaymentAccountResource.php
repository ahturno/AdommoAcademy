<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Enums\PaymentAccountType;
use App\Filament\Resources\PaymentAccountResource\Pages;
use App\Modules\Fee\Models\PaymentAccount;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentAccountResource extends Resource
{
    protected static ?string $model = PaymentAccount::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wallet';

    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Payment Account';

    protected static ?string $pluralModelLabel = 'Payment Accounts';

    protected static ?string $navigationLabel = 'Payment Accounts';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            Select::make('branch_id')->label('Branch')->relationship('branch', 'name')->searchable()->preload(),
            TextInput::make('name')->label('Account Name')->required()->maxLength(100)
                ->helperText('e.g. Cash, bKash (Personal)'),
            Select::make('type')->label('Type')->options(PaymentAccountType::options())->default('cash')->required(),
            TextInput::make('account_number')->label('Number (for bKash/Bank)')->maxLength(50),
            TextInput::make('opening_balance')->label('Opening Balance (Tk)')->numeric()->default(0)
                ->helperText('Only when creating a new account; afterwards the balance changes through the ledger only.'),
            TextInput::make('current_balance')->label('Current Balance (Tk)')->numeric()->disabled()->dehydrated(false),
            Select::make('status')->label('Status')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Account')->searchable(),
                TextColumn::make('type')->label('Type')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('account_number')->label('Number')->placeholder('—'),
                TextColumn::make('current_balance')->label('Balance (Tk)')->money('BDT')->sortable(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([EditAction::make()->label('Edit')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentAccounts::route('/'),
            'create' => Pages\CreatePaymentAccount::route('/create'),
            'edit' => Pages\EditPaymentAccount::route('/{record}/edit'),
        ];
    }
}
