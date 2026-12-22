<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SmsCampaignResource\Pages;
use App\Modules\Sms\Models\SmsCampaign;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Bulk SMS পাঠানোর ইতিহাস — নতুন পাঠাতে "Bulk SMS পাঠান" পেজ */
class SmsCampaignResource extends Resource
{
    protected static ?string $model = SmsCampaign::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|\UnitEnum|null $navigationGroup = 'SMS';

    protected static ?int $navigationSort = 24;

    protected static ?string $modelLabel = 'Bulk SMS ইতিহাস';

    protected static ?string $pluralModelLabel = 'Bulk SMS ইতিহাস';

    protected static ?string $navigationLabel = 'Bulk SMS ইতিহাস';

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
                TextColumn::make('created_at')->label('সময়')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('title')->label('শিরোনাম')->searchable()->placeholder('—'),
                TextColumn::make('message_body')->label('লেখা')->limit(60)->wrap(),
                TextColumn::make('total_recipients')->label('প্রাপক'),
                TextColumn::make('total_credits_used')->label('credit খরচ'),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSmsCampaigns::route('/'),
        ];
    }
}
