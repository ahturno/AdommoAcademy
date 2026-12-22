<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GuardianResource\Pages;
use App\Modules\Admission\Models\Guardian;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GuardianResource extends Resource
{
    protected static ?string $model = Guardian::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Student Details';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Guardian';

    protected static ?string $pluralModelLabel = 'Guardians';

    protected static ?string $navigationLabel = 'Guardians List';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            TextInput::make('name')->label('Guardian Name')->required()->maxLength(150),
            Select::make('relation')->label('Relation')->options(['father' => 'Father', 'mother' => 'Mother', 'guardian' => 'Guardian'])->default('guardian')->required(),
            TextInput::make('phone')->label('Phone (SMS will be sent here)')->tel()->required()->maxLength(30),
            TextInput::make('whatsapp_phone')->label('WhatsApp Number')->tel()->maxLength(30),
            TextInput::make('email')->label('Email')->email()->maxLength(150),
            TextInput::make('occupation')->label('Occupation')->maxLength(100),
            Textarea::make('address')->label('Address'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('relation')->label('Relation')
                    ->formatStateUsing(fn ($state) => ['father' => 'Father', 'mother' => 'Mother', 'guardian' => 'Guardian'][$state] ?? $state),
                TextColumn::make('phone')->label('Phone')->searchable(),
                TextColumn::make('students_count')->label('Number of Children')->counts('students'),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGuardians::route('/'),
            'create' => Pages\CreateGuardian::route('/create'),
            'edit' => Pages\EditGuardian::route('/{record}/edit'),
        ];
    }
}
