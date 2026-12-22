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

/** প্রতিটা SMS-এর log — gateway না থাকলে queued (log mode) অবস্থায় থাকে */
class SmsMessageResource extends Resource
{
    protected static ?string $model = SmsMessage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|\UnitEnum|null $navigationGroup = 'SMS';

    protected static ?int $navigationSort = 23;

    protected static ?string $modelLabel = 'SMS লগ';

    protected static ?string $pluralModelLabel = 'SMS লগ';

    protected static ?string $navigationLabel = 'SMS লগ (queue)';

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
                TextColumn::make('queued_at')->label('সময়')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('trigger_type')->label('ধরন')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('recipient_name')->label('প্রাপক')->searchable()->placeholder('—'),
                TextColumn::make('recipient_phone')->label('ফোন')->searchable(),
                TextColumn::make('message_body')->label('লেখা')->limit(70)->wrap(),
                TextColumn::make('credits_charged')->label('credit'),
                TextColumn::make('status')->label('অবস্থা')->badge()
                    ->color(fn ($state) => match ($state) {
                        SmsMessageStatus::Delivered, SmsMessageStatus::Sent => 'success',
                        SmsMessageStatus::Queued => 'warning',
                        default => 'danger',
                    })
                    ->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('provider_key')->label('Gateway')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label('অবস্থা')->options(SmsMessageStatus::options()),
                SelectFilter::make('trigger_type')->label('ধরন')->options(SmsTriggerType::options()),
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
