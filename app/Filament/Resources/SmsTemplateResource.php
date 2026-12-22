<?php

namespace App\Filament\Resources;

use App\Enums\SmsTriggerType;
use App\Filament\Resources\SmsTemplateResource\Pages;
use App\Modules\Sms\Models\SmsTemplate;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SmsTemplateResource extends Resource
{
    protected static ?string $model = SmsTemplate::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|\UnitEnum|null $navigationGroup = 'SMS';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'SMS টেমপ্লেট';

    protected static ?string $pluralModelLabel = 'SMS টেমপ্লেট';

    protected static ?string $navigationLabel = 'SMS টেমপ্লেট';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            TextInput::make('name')->label('টেমপ্লেটের নাম')->required()->maxLength(100),
            Select::make('trigger_type')->label('কখন যাবে')->options(SmsTriggerType::options())->required(),
            Textarea::make('body')->label('SMS-এর লেখা')->required()->rows(4)
                ->helperText('Placeholder: {{student_name}}, {{guardian_name}}, {{batch_name}}, {{institute_name}}, {{date}}, {{amount}}, {{due_amount}}, {{due_date}}, {{receipt_number}}, {{exam_name}}, {{result}}। বাংলা SMS ৭০ অক্ষরে ১ credit।'),
            Select::make('language')->label('ভাষা')->options(['bn' => 'বাংলা', 'en' => 'English'])->default('bn')->required(),
            Toggle::make('is_active')->label('চালু আছে')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('নাম')->searchable(),
                TextColumn::make('trigger_type')->label('ধরন')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('body')->label('লেখা')->limit(60)->wrap(),
                IconColumn::make('is_active')->label('চালু')->boolean(),
            ])
            ->recordActions([EditAction::make()->label('সম্পাদনা')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSmsTemplates::route('/'),
            'create' => Pages\CreateSmsTemplate::route('/create'),
            'edit' => Pages\EditSmsTemplate::route('/{record}/edit'),
        ];
    }
}
