<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SmsCampaignResource\Pages;
use App\Modules\Sms\Models\SmsCampaign;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Bulk SMS sending history — use the "Bulk SMS" page to send a new one */
class SmsCampaignResource extends Resource
{
    protected static ?string $model = SmsCampaign::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|\UnitEnum|null $navigationGroup = 'SMS';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'SMS Campaign';

    protected static ?string $pluralModelLabel = 'SMS History';

    protected static ?string $navigationLabel = 'SMS History';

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
                TextColumn::make('created_at')->label('Time')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('title')->label('Title')->searchable()->placeholder('—'),
                TextColumn::make('message_body')->label('Message')->limit(60)->wrap(),
                TextColumn::make('total_recipients')->label('Recipient'),
                TextColumn::make('total_credits_used')->label('Credits Used'),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state?->label()),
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
