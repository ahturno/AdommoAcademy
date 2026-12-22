<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Filament\Resources\FeeCategoryResource\Pages;
use App\Modules\Fee\Models\FeeCategory;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FeeCategoryResource extends Resource
{
    protected static ?string $model = FeeCategory::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|\UnitEnum|null $navigationGroup = 'ফি ও হিসাব';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'ফি খাত';

    protected static ?string $pluralModelLabel = 'ফি খাতসমূহ';

    protected static ?string $navigationLabel = 'ফি খাতসমূহ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            TextInput::make('name')->label('খাতের নাম')->required()->maxLength(100)
                ->helperText('যেমন: মাসিক বেতন, ভর্তি ফি, পরীক্ষার ফি'),
            TextInput::make('slug')->label('কোড (slug)')->required()->maxLength(80)
                ->helperText('English ছোট হাতের, যেমন monthly_tuition'),
            Toggle::make('is_recurring')->label('প্রতি মাসে আসে (recurring)'),
            TextInput::make('sort_order')->label('ক্রম')->numeric()->default(0),
            Select::make('status')->label('অবস্থা')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('খাত')->searchable()->sortable(),
                TextColumn::make('slug')->label('কোড'),
                IconColumn::make('is_recurring')->label('মাসিক')->boolean(),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([EditAction::make()->label('সম্পাদনা')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFeeCategories::route('/'),
            'create' => Pages\CreateFeeCategory::route('/create'),
            'edit' => Pages\EditFeeCategory::route('/{record}/edit'),
        ];
    }
}
