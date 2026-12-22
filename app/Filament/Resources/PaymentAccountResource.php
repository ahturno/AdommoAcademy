<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Enums\PaymentAccountType;
use App\Filament\Resources\PaymentAccountResource\Pages;
use App\Modules\Fee\Models\PaymentAccount;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentAccountResource extends Resource
{
    protected static ?string $model = PaymentAccount::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wallet';

    protected static string|\UnitEnum|null $navigationGroup = 'ফি ও হিসাব';

    protected static ?int $navigationSort = 12;

    protected static ?string $modelLabel = 'টাকার হিসাব';

    protected static ?string $pluralModelLabel = 'টাকার হিসাবসমূহ';

    protected static ?string $navigationLabel = 'টাকার হিসাব (ক্যাশ/বিকাশ)';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            Select::make('branch_id')->label('শাখা')->relationship('branch', 'name')->searchable()->preload(),
            TextInput::make('name')->label('হিসাবের নাম')->required()->maxLength(100)
                ->helperText('যেমন: নগদ ক্যাশ, বিকাশ (পার্সোনাল)'),
            Select::make('type')->label('ধরন')->options(PaymentAccountType::options())->default('cash')->required(),
            TextInput::make('account_number')->label('নম্বর (বিকাশ/ব্যাংক হলে)')->maxLength(50),
            TextInput::make('opening_balance')->label('শুরুর ব্যালেন্স (৳)')->numeric()->default(0)
                ->helperText('শুধু নতুন হিসাব তৈরির সময়; পরে ব্যালেন্স ledger দিয়েই বদলাবে।'),
            TextInput::make('current_balance')->label('বর্তমান ব্যালেন্স (৳)')->numeric()->disabled()->dehydrated(false),
            Select::make('status')->label('অবস্থা')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('হিসাব')->searchable(),
                TextColumn::make('type')->label('ধরন')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('account_number')->label('নম্বর')->placeholder('—'),
                TextColumn::make('current_balance')->label('ব্যালেন্স (৳)')->money('BDT')->sortable(),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([EditAction::make()->label('সম্পাদনা')]);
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
