<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GuardianResource\Pages;
use App\Modules\Admission\Models\Guardian;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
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

    protected static string|\UnitEnum|null $navigationGroup = 'ভর্তি ও শিক্ষার্থী';

    protected static ?int $navigationSort = 8;

    protected static ?string $modelLabel = 'অভিভাবক';

    protected static ?string $pluralModelLabel = 'অভিভাবকগণ';

    protected static ?string $navigationLabel = 'অভিভাবকগণ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            TextInput::make('name')->label('অভিভাবকের নাম')->required()->maxLength(150),
            Select::make('relation')->label('সম্পর্ক')->options(['father' => 'বাবা', 'mother' => 'মা', 'guardian' => 'অভিভাবক'])->default('guardian')->required(),
            TextInput::make('phone')->label('ফোন (SMS যাবে)')->tel()->required()->maxLength(30),
            TextInput::make('whatsapp_phone')->label('WhatsApp নম্বর')->tel()->maxLength(30),
            TextInput::make('email')->label('ইমেইল')->email()->maxLength(150),
            TextInput::make('occupation')->label('পেশা')->maxLength(100),
            Textarea::make('address')->label('ঠিকানা'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('নাম')->searchable()->sortable(),
                TextColumn::make('relation')->label('সম্পর্ক')
                    ->formatStateUsing(fn ($state) => ['father' => 'বাবা', 'mother' => 'মা', 'guardian' => 'অভিভাবক'][$state] ?? $state),
                TextColumn::make('phone')->label('ফোন')->searchable(),
                TextColumn::make('students_count')->label('সন্তান সংখ্যা')->counts('students'),
            ])
            ->recordActions([
                EditAction::make()->label('সম্পাদনা'),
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
