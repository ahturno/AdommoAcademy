<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LeadResource\Pages;
use App\Modules\Leads\Models\Lead;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-phone';

    protected static string|\UnitEnum|null $navigationGroup = 'Leads';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Lead';

    protected static ?string $pluralModelLabel = 'Leads';

    protected static ?string $navigationLabel = 'Leads';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            TextInput::make('name')->label('Name')->required()->maxLength(150),
            TextInput::make('phone')->label('Phone')->required()->tel()->maxLength(30),
            TextInput::make('class_interest')->label('Class Interest')->maxLength(80),
            TextInput::make('source')->label('Source')->maxLength(80),
            Select::make('status')->label('Status')->options(Lead::STATUSES)->default('new')->required(),
            DatePicker::make('follow_up_on')->label('Follow-up Date'),
            Textarea::make('note')->label('Note'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable(),
                TextColumn::make('phone')->label('Phone')->searchable(),
                TextColumn::make('class_interest')->label('Class Interest'),
                TextColumn::make('source')->label('Source'),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('follow_up_on')->label('Follow-up')->date()->sortable(),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeads::route('/'),
            'create' => Pages\CreateLead::route('/create'),
            'edit' => Pages\EditLead::route('/{record}/edit'),
        ];
    }
}
