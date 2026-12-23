<?php

namespace App\Filament\Resources;

use App\Enums\SalaryStatus;
use App\Filament\Resources\SalaryRecordResource\Pages;
use App\Modules\Hr\Models\SalaryRecord;
use App\Modules\Hr\Services\SalaryService;
use App\Support\TenantContext;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SalaryRecordResource extends Resource
{
    protected static ?string $model = SalaryRecord::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Salary';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Teacher Salary';

    protected static ?string $pluralModelLabel = 'Salary Records';

    protected static ?string $modelLabel = 'Salary Record';

    /** Recompute the disabled net field from the live amount fields. */
    private static function recalculateNet(Get $get, Set $set): void
    {
        $set('net_amount', SalaryService::calculateNet(
            (float) ($get('base_amount') ?? 0),
            (float) ($get('bonus_amount') ?? 0),
            (float) ($get('deduction_amount') ?? 0),
            (float) ($get('advance_amount') ?? 0),
        ));
    }

    private static function amountField(string $name, string $label, bool $required = false): TextInput
    {
        return TextInput::make($name)->label($label)->numeric()->minValue(0)
            ->prefix('BDT')->default(0)->required($required)->live(onBlur: true)
            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateNet($get, $set));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => TenantContext::resolveId()),
            Select::make('teacher_id')->label('Teacher')->required()->searchable()
                ->relationship('teacher', 'name', modifyQueryUsing: fn ($query) => $query
                    ->where('institute_id', TenantContext::resolveId() ?? 0)->orderBy('name')),
            TextInput::make('salary_month')->label('Month (YYYY-MM)')->required()
                ->placeholder(now()->format('Y-m'))->maxLength(7)
                ->rule('regex:/^\d{4}-(0[1-9]|1[0-2])$/')
                ->validationMessages(['regex' => 'Month must be in YYYY-MM format, e.g. '.now()->format('Y-m').'.']),
            self::amountField('base_amount', 'Basic Salary', required: true),
            self::amountField('bonus_amount', 'Bonus'),
            self::amountField('deduction_amount', 'Deduction'),
            self::amountField('advance_amount', 'Advance Already Taken'),
            // Calculated, never typed: base + bonus − deduction − advance.
            // Disabled fields are not dehydrated by default, so opt back in.
            TextInput::make('net_amount')->label('Net Salary (calculated)')->numeric()
                ->prefix('BDT')->default(0)->disabled()->dehydrated(true)
                ->helperText('Basic + Bonus − Deduction − Advance. Updates automatically.'),
            TextInput::make('paid_amount')->label('Already Paid')->numeric()
                ->prefix('BDT')->default(0)->disabled()->dehydrated(false)
                ->helperText('Updated by salary payments, not typed here.'),
            Placeholder::make('due_amount')->label('Due')
                ->content(fn (Get $get) => 'Tk '.number_format(max(0,
                    (float) ($get('net_amount') ?? 0) - (float) ($get('paid_amount') ?? 0)), 0)),
            Select::make('status')->label('Status')->options(SalaryStatus::options())
                ->default(SalaryStatus::Draft->value)->required()
                ->helperText('Workflow: Draft → Approved → Partially Paid → Paid. Payment actions update the last two automatically.'),
            Textarea::make('notes')->label('Notes')->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('teacher.name')->label('Teacher')->searchable()->placeholder('—'),
                TextColumn::make('salary_month')->label('Month')->sortable(),
                TextColumn::make('base_amount')->label('Basic')->money('BDT')->toggleable(),
                TextColumn::make('bonus_amount')->label('Bonus')->money('BDT')->toggleable(),
                TextColumn::make('deduction_amount')->label('Deduction')->money('BDT')->toggleable(),
                TextColumn::make('advance_amount')->label('Advance')->money('BDT')->toggleable(),
                TextColumn::make('net_amount')->label('Net Salary')->money('BDT')->sortable(),
                TextColumn::make('paid_amount')->label('Paid')->money('BDT'),
                TextColumn::make('due_amount')->label('Due')
                    ->state(fn (SalaryRecord $record) => $record->dueAmount())
                    ->money('BDT')
                    ->color(fn (SalaryRecord $record) => $record->dueAmount() > 0 ? 'danger' : 'success'),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => match ($state) {
                        SalaryStatus::Paid => 'success',
                        SalaryStatus::PartiallyPaid => 'warning',
                        SalaryStatus::Approved => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(SalaryStatus::options()),
                SelectFilter::make('teacher_id')->label('Teacher')
                    ->relationship('teacher', 'name', modifyQueryUsing: fn ($query) => $query
                        ->where('institute_id', TenantContext::resolveId() ?? 0)->orderBy('name')),
                SelectFilter::make('salary_month')->label('Month')
                    ->options(fn () => SalaryRecord::withoutGlobalScopes()
                        ->where('institute_id', TenantContext::resolveId() ?? 0)
                        ->distinct()->orderByDesc('salary_month')
                        ->pluck('salary_month', 'salary_month')),
            ])
            ->defaultSort('salary_month', 'desc')
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (SalaryRecord $record) => $record->status === SalaryStatus::Draft)
                    ->action(function (SalaryRecord $record) {
                        $record->update(['status' => SalaryStatus::Approved]);
                        Notification::make()->title('Salary approved')->success()->send();
                    }),
                Action::make('paySalary')
                    ->label('Pay Salary')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (SalaryRecord $record) => in_array($record->status, [SalaryStatus::Approved, SalaryStatus::PartiallyPaid], true)
                        && $record->dueAmount() > 0)
                    ->schema([
                        TextInput::make('amount')->label('Payment Amount (Tk)')->numeric()
                            ->required()->minValue(1)
                            ->default(fn (SalaryRecord $record) => $record->dueAmount())
                            ->helperText(fn (SalaryRecord $record) => 'Due: Tk '.number_format($record->dueAmount(), 0)
                                .($record->teacher?->bank_account ? ' — Account: '.$record->teacher->bank_account : '')),
                        Select::make('method')->label('Method')->required()->default('cash')
                            ->options(['cash' => 'Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank']),
                        TextInput::make('reference')->label('TrxID / Reference')->maxLength(100),
                    ])
                    ->action(function (SalaryRecord $record, array $data) {
                        try {
                            app(SalaryService::class)->pay(
                                $record, (float) $data['amount'], $data['method'],
                                $data['reference'] ?? null, auth()->user(),
                            );
                            Notification::make()->title('Salary payment recorded')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSalaryRecords::route('/'),
            'create' => Pages\CreateSalaryRecord::route('/create'),
            'edit' => Pages\EditSalaryRecord::route('/{record}/edit'),
        ];
    }
}
