<?php

namespace App\Filament\Resources;

use App\Enums\BatchStatus;
use App\Filament\Resources\BatchResource\Pages;
use App\Modules\Academic\Models\Batch;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BatchResource extends Resource
{
    protected static ?string $model = Batch::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|\UnitEnum|null $navigationGroup = 'একাডেমিক সেটআপ';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'ব্যাচ';

    protected static ?string $pluralModelLabel = 'ব্যাচসমূহ';

    protected static ?string $navigationLabel = 'ব্যাচসমূহ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            Select::make('branch_id')->label('শাখা')->relationship('branch', 'name')->required()->searchable()->preload(),
            Select::make('academic_session_id')->label('শিক্ষাবর্ষ')->relationship('academicSession', 'name')->required()->preload(),
            Select::make('academic_class_id')->label('ক্লাস')->relationship('academicClass', 'name')->required()->preload(),
            TextInput::make('name')->label('ব্যাচের নাম')->required()->maxLength(150),
            TextInput::make('code')->label('কোড')->required()->maxLength(30),
            TextInput::make('capacity')->label('আসন সংখ্যা (capacity)')->numeric()->default(10)->required()
                ->helperText('সাধারণত ১০ জন; পূর্ণ হলেও ভর্তি আটকাবে না — সতর্কতা ও waitlist আসবে।'),
            Toggle::make('allow_over_capacity')->label('Capacity-র বেশি ভর্তি চলবে (soft limit)')->default(true),
            Toggle::make('waitlist_enabled')->label('Waitlist চালু')->default(true),
            DatePicker::make('starts_on')->label('শুরুর তারিখ'),
            DatePicker::make('ends_on')->label('শেষের তারিখ'),
            Select::make('status')->label('অবস্থা')->options(BatchStatus::options())->default('active')->required(),
            Textarea::make('notes')->label('নোট'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('নাম')->searchable()->sortable(),
                TextColumn::make('code')->label('কোড')->searchable(),
                TextColumn::make('academicClass.name')->label('ক্লাস'),
                TextColumn::make('branch.name')->label('শাখা'),
                TextColumn::make('seats')->label('শিক্ষার্থী / আসন')
                    ->state(fn (Batch $record) => $record->activeStudentCount().' / '.$record->capacity)
                    ->badge()
                    ->color(fn (Batch $record) => $record->isFull() ? 'warning' : 'success'),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('সম্পাদনা'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBatchs::route('/'),
            'create' => Pages\CreateBatch::route('/create'),
            'edit' => Pages\EditBatch::route('/{record}/edit'),
        ];
    }
}
