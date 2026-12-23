<?php

namespace App\Filament\Resources;

use App\Enums\BloodGroup;
use App\Enums\Gender;
use App\Filament\Resources\StaffResource\Pages;
use App\Modules\Hr\Models\Staff;
use App\Support\TenantContext;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StaffResource extends Resource
{
    protected static ?string $model = Staff::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|\UnitEnum|null $navigationGroup = 'Employee Management';

    protected static ?string $navigationLabel = 'Staff List';

    protected static ?string $modelLabel = 'Staff';

    protected static ?string $pluralModelLabel = 'Staff';

    protected static ?string $slug = 'staff';

    protected static ?int $navigationSort = 40;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => TenantContext::resolveId()),
            TextInput::make('name')->label('Name (English)')->required()->maxLength(150),
            TextInput::make('name_bn')->label('Name (Bengali)')->maxLength(150),
            Select::make('gender')->label('Gender')->options(Gender::options()),
            DatePicker::make('date_of_birth')->label('Date of Birth')->maxDate(now()),
            TextInput::make('phone')->label('Phone')->tel()->maxLength(30),
            TextInput::make('email')->label('Email')->email()->maxLength(150),
            TextInput::make('designation')->label('Designation')->maxLength(100)
                ->placeholder('e.g. Office Assistant, Accountant, Peon'),
            TextInput::make('salary')->label('Monthly Salary')->numeric()->minValue(0)
                ->prefix('BDT')->default(0),
            DatePicker::make('joining_date')->label('Joining Date'),
            TextInput::make('nid_number')->label('NID Number')->maxLength(30),
            Select::make('blood_group')->label('Blood Group')->options(BloodGroup::options()),
            TextInput::make('emergency_contact')->label('Emergency Contact')->tel()->maxLength(60)
                ->helperText('Name and phone of the person to call in an emergency.'),
            Textarea::make('address')->label('Address')->rows(2),
            FileUpload::make('photo_path')->label('Photo')->image()
                ->disk('public')->directory('staff-photos')->maxSize(2048),
            Select::make('status')->label('Status')->options(Staff::statusOptions())
                ->required()->default('active'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')->label('Photo')->circular()->disk('public'),
                TextColumn::make('name')->label('Name')->searchable()->sortable()
                    ->description(fn (Staff $record) => $record->name_bn),
                TextColumn::make('designation')->label('Designation')->searchable()->placeholder('—'),
                TextColumn::make('phone')->label('Phone')->searchable()->placeholder('—'),
                TextColumn::make('email')->label('Email')->toggleable(isToggledHiddenByDefault: true)->placeholder('—'),
                TextColumn::make('blood_group')->label('Blood Group')->placeholder('—')
                    ->formatStateUsing(fn ($state) => $state ? (BloodGroup::tryFrom((string) $state)?->label() ?? $state) : null),
                TextColumn::make('nid_number')->label('NID')->searchable()->toggleable(isToggledHiddenByDefault: true)->placeholder('—'),
                TextColumn::make('salary')->label('Salary')->money('BDT')->sortable(),
                TextColumn::make('joining_date')->label('Joining Date')->date('d/m/Y')->sortable()->placeholder('—'),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => $state === 'active' ? 'success' : 'gray')
                    ->formatStateUsing(fn ($state) => Staff::statusOptions()[$state] ?? $state),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(Staff::statusOptions()),
                SelectFilter::make('blood_group')->label('Blood Group')->options(BloodGroup::options()),
                SelectFilter::make('designation')->label('Designation')
                    ->options(fn () => Staff::withoutGlobalScopes()
                        ->where('institute_id', TenantContext::resolveId() ?? 0)
                        ->whereNotNull('designation')->where('designation', '!=', '')
                        ->distinct()->orderBy('designation')
                        ->pluck('designation', 'designation')),
            ])
            ->recordActions([EditAction::make()->label('Edit')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStaff::route('/'),
            'create' => Pages\CreateStaff::route('/create'),
            'edit' => Pages\EditStaff::route('/{record}/edit'),
        ];
    }
}
