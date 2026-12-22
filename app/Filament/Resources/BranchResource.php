<?php

namespace App\Filament\Resources;

use App\Enums\ActiveStatus;
use App\Filament\Resources\BranchResource\Pages;
use App\Modules\Academic\Models\Branch;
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

class BranchResource extends Resource
{
    protected static ?string $model = Branch::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static string|\UnitEnum|null $navigationGroup = 'একাডেমিক সেটআপ';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'শাখা';

    protected static ?string $pluralModelLabel = 'শাখাসমূহ';

    protected static ?string $navigationLabel = 'শাখাসমূহ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            TextInput::make('name')->label('শাখার নাম')->required()->maxLength(150),
            TextInput::make('code')->label('কোড')->required()->maxLength(30),
            Textarea::make('address')->label('ঠিকানা'),
            TextInput::make('phone')->label('ফোন')->tel()->maxLength(30),
            TextInput::make('email')->label('ইমেইল')->email()->maxLength(150),
            Toggle::make('is_main')->label('প্রধান শাখা'),
            Select::make('status')->label('অবস্থা')->options(ActiveStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('নাম')->searchable()->sortable(),
                TextColumn::make('code')->label('কোড')->searchable(),
                TextColumn::make('institute.name')->label('প্রতিষ্ঠান'),
                IconColumn::make('is_main')->label('প্রধান শাখা')->boolean(),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('সম্পাদনা'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBranchs::route('/'),
            'create' => Pages\CreateBranch::route('/create'),
            'edit' => Pages\EditBranch::route('/{record}/edit'),
        ];
    }
}
