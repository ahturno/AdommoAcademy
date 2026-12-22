<?php

namespace App\Filament\Resources;

use App\Enums\SmsMessageStatus;
use App\Enums\SmsTriggerType;
use App\Filament\Resources\SmsMessageResource\Pages;
use App\Modules\Sms\Models\SmsMessage;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Log of every SMS — stays queued (log mode) without a gateway */
class SmsMessageResource extends Resource
{
    protected static ?string $model = SmsMessage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|\UnitEnum|null $navigationGroup = 'SMS';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'SMS Message';

    protected static ?string $pluralModelLabel = 'SMS Log';

    protected static ?string $navigationLabel = 'SMS Log';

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
                TextColumn::make('queued_at')->label('Time')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('trigger_type')->label('Type')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('recipient_name')->label('Recipient')->searchable()->placeholder('—'),
                TextColumn::make('recipient_phone')->label('Phone')->searchable(),
                TextColumn::make('message_body')->label('Message')->limit(70)->wrap(),
                TextColumn::make('credits_charged')->label('Credits'),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => match ($state) {
                        SmsMessageStatus::Delivered, SmsMessageStatus::Sent => 'success',
                        SmsMessageStatus::Queued => 'warning',
                        default => 'danger',
                    })
                    ->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('provider_key')->label('Gateway')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(SmsMessageStatus::options()),
                SelectFilter::make('trigger_type')->label('Type')->options(SmsTriggerType::options()),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSmsMessages::route('/'),
        ];
    }
}
