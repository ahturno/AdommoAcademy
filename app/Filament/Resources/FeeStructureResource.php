<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Filament\Resources\FeeStructureResource\Pages;
use App\Modules\Fee\Models\FeeStructure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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

    protected static string|\UnitEnum|null $navigationGroup = 'ফি ও হিসাব';

    protected static ?int $navigationSort = 11;

    protected static ?string $modelLabel = 'ফি কাঠামো';

    protected static ?string $pluralModelLabel = 'ফি কাঠামো';

    protected static ?string $navigationLabel = 'ফি কাঠামো';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            Select::make('fee_category_id')->label('ফি খাত')->relationship('feeCategory', 'name')->required()->preload(),
            Select::make('batch_id')->label('ব্যাচ (নির্দিষ্ট হলে)')->relationship('batch', 'name')->searchable()->preload()
                ->helperText('ব্যাচ দিলে শুধু ওই ব্যাচে, ক্লাস দিলে ওই ক্লাসের সব ব্যাচে প্রযোজ্য।'),
            Select::make('academic_class_id')->label('ক্লাস')->relationship('academicClass', 'name')->preload(),
            Select::make('academic_session_id')->label('শিক্ষাবর্ষ')->relationship('academicSession', 'name')->preload(),
            TextInput::make('amount')->label('টাকার পরিমাণ (৳)')->numeric()->required()->minValue(0),
            Select::make('billing_cycle')->label('চক্র')->options([
                'one_time' => 'একবার', 'monthly' => 'মাসিক', 'quarterly' => 'ত্রৈমাসিক', 'yearly' => 'বার্ষিক',
            ])->default('monthly')->required(),
            DatePicker::make('effective_from')->label('কার্যকর শুরু')->required()->default(now()),
            DatePicker::make('effective_to')->label('কার্যকর শেষ'),
            Select::make('status')->label('অবস্থা')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('feeCategory.name')->label('খাত'),
                TextColumn::make('batch.name')->label('ব্যাচ')->placeholder('—'),
                TextColumn::make('academicClass.name')->label('ক্লাস')->placeholder('—'),
                TextColumn::make('amount')->label('পরিমাণ (৳)')->money('BDT')->sortable(),
                TextColumn::make('billing_cycle')->label('চক্র')
                    ->formatStateUsing(fn ($state) => ['one_time' => 'একবার', 'monthly' => 'মাসিক', 'quarterly' => 'ত্রৈমাসিক', 'yearly' => 'বার্ষিক'][$state] ?? $state),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([EditAction::make()->label('সম্পাদনা')]);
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
