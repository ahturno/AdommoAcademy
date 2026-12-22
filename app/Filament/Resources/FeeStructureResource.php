<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Filament\Resources\FeeStructureResource\Pages;
use App\Modules\Fee\Models\FeeStructure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FeeStructureResource extends Resource
{
    protected static ?string $model = FeeStructure::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calculator';

    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Fee Structure';

    protected static ?string $pluralModelLabel = 'Fee Structures';

    protected static ?string $navigationLabel = 'Fee Structures';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            Select::make('fee_category_id')->label('Fee Category')->relationship('feeCategory', 'name')->required()->preload(),
            Select::make('batch_id')->label('Batch (if specific)')->relationship('batch', 'name')->searchable()->preload()
                ->helperText('If a batch is selected it applies to that batch only; if a class is selected it applies to all batches of that class.'),
            Select::make('academic_class_id')->label('Class')->relationship('academicClass', 'name')->preload(),
            Select::make('academic_session_id')->label('Academic Session')->relationship('academicSession', 'name')->preload(),
            TextInput::make('amount')->label('Amount (Tk)')->numeric()->required()->minValue(0),
            Select::make('billing_cycle')->label('Billing Cycle')->options([
                'one_time' => 'One-time', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'yearly' => 'Yearly',
            ])->default('monthly')->required(),
            DatePicker::make('effective_from')->label('Effective From')->required()->default(now()),
            DatePicker::make('effective_to')->label('Effective To'),
            Select::make('status')->label('Status')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('feeCategory.name')->label('Fee Category'),
                TextColumn::make('batch.name')->label('Batch')->placeholder('—'),
                TextColumn::make('academicClass.name')->label('Class')->placeholder('—'),
                TextColumn::make('amount')->label('Amount (Tk)')->money('BDT')->sortable(),
                TextColumn::make('billing_cycle')->label('Billing Cycle')
                    ->formatStateUsing(fn ($state) => ['one_time' => 'One-time', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'yearly' => 'Yearly'][$state] ?? $state),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([EditAction::make()->label('Edit')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFeeStructures::route('/'),
            'create' => Pages\CreateFeeStructure::route('/create'),
            'edit' => Pages\EditFeeStructure::route('/{record}/edit'),
        ];
    }
}
