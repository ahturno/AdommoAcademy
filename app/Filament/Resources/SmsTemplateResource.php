<?php

namespace App\Filament\Resources;

use App\Enums\SmsTriggerType;
use App\Filament\Resources\SmsTemplateResource\Pages;
use App\Modules\Sms\Models\SmsTemplate;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Hidden;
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

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'SMS Template';

    protected static ?string $pluralModelLabel = 'SMS Templates';

    protected static ?string $navigationLabel = 'SMS Templates';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            TextInput::make('name')->label('Template Name')->required()->maxLength(100),
            Select::make('trigger_type')->label('Trigger')->options(SmsTriggerType::options())->required(),
            Textarea::make('body')->label('SMS Text')->required()->rows(4)
                ->helperText('Placeholders: {{student_name}}, {{guardian_name}}, {{batch_name}}, {{institute_name}}, {{date}}, {{amount}}, {{due_amount}}, {{due_date}}, {{receipt_number}}, {{exam_name}}, {{result}}. A Bengali SMS uses 1 credit per 70 characters.'),
            Select::make('language')->label('Language')->options(['bn' => 'Bengali', 'en' => 'English'])->default('bn')->required(),
            Toggle::make('is_active')->label('Enabled')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable(),
                TextColumn::make('trigger_type')->label('Type')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('body')->label('Message')->limit(60)->wrap(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make()->label('Edit')]);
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
