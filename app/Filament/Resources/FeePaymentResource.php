<?php

namespace App\Filament\Resources;

use App\Enums\FeePaymentStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\FeePaymentResource\Pages;
use App\Modules\Fee\Models\FeePayment;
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

class FeePaymentResource extends Resource
{
    protected static ?string $model = FeePayment::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'ফি ও হিসাব';

    protected static ?int $navigationSort = 14;

    protected static ?string $modelLabel = 'ফি জমা';

    protected static ?string $pluralModelLabel = 'ফি জমা ও রসিদ';

    protected static ?string $navigationLabel = 'ফি জমা ও রসিদ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('student_id')->label('শিক্ষার্থী')->relationship('student', 'name_en')->required()->searchable()->preload()
                ->helperText('টাকা সবচেয়ে পুরনো বকেয়া বিল থেকে শোধ হবে; আংশিক জমাও চলবে।'),
            TextInput::make('amount')->label('জমার পরিমাণ (৳)')->numeric()->required()->minValue(1),
            Select::make('payment_account_id')->label('কোন হিসাবে জমা')->required()
                ->options(fn () => PaymentAccount::query()->where('status', 'active')->pluck('name', 'id')),
            Select::make('method')->label('মাধ্যম')->options(PaymentMethod::options())->default('cash')->required(),
            TextInput::make('transaction_reference')->label('TrxID / রেফারেন্স (বিকাশ হলে)')->maxLength(100),
            DatePicker::make('paid_on')->label('জমার তারিখ')->default(now())->required(),
            Toggle::make('send_sms')->label('অভিভাবককে রসিদ SMS পাঠান (queue)')->default(true),
            Textarea::make('notes')->label('নোট'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('receipt_number')->label('রসিদ নং')->searchable()->sortable(),
                TextColumn::make('student.name_en')->label('শিক্ষার্থী')->searchable(),
                TextColumn::make('amount')->label('পরিমাণ (৳)')->money('BDT')->sortable(),
                TextColumn::make('method')->label('মাধ্যম')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('paymentAccount.name')->label('হিসাব'),
                TextColumn::make('paid_on')->label('তারিখ')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->label('অবস্থা')->badge()
                    ->color(fn ($state) => $state === FeePaymentStatus::Completed ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->filters([
                SelectFilter::make('status')->label('অবস্থা')->options(FeePaymentStatus::options()),
                SelectFilter::make('method')->label('মাধ্যম')->options(PaymentMethod::options()),
            ])
            ->defaultSort('paid_on', 'desc')
            ->recordActions([
                Action::make('cancelPayment')
                    ->label('বাতিল করুন')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('পেমেন্ট বাতিল করবেন?')
                    ->modalDescription('বকেয়া ফেরত আসবে এবং হিসাবে উল্টো ledger entry হবে। পুরনো রসিদ মুছে যাবে না।')
                    ->schema([TextInput::make('reason')->label('বাতিলের কারণ')->maxLength(255)])
                    ->visible(fn (FeePayment $record) => $record->status === FeePaymentStatus::Completed)
                    ->action(function (FeePayment $record, array $data) {
                        try {
                            app(FeeService::class)->cancelPayment($record, $data['reason'] ?? null, auth()->user());
                            Notification::make()->title('পেমেন্ট বাতিল হয়েছে, বকেয়া ফেরত এসেছে')->success()->send();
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
