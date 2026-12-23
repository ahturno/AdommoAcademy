<?php

namespace App\Filament\Resources;

use App\Enums\BloodGroup;
use App\Enums\Gender;
use App\Enums\TeacherStatus;
use App\Filament\Resources\TeacherResource\Pages;
use App\Modules\Hr\Models\Teacher;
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

class TeacherResource extends Resource
{
    protected static ?string $model = Teacher::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|\UnitEnum|null $navigationGroup = 'Teachers Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Teachers List';

    protected static ?string $pluralModelLabel = 'Teachers';

    protected static ?string $modelLabel = 'Teacher';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => TenantContext::resolveId()),
            // Branch only — the institute is always the current tenant, never picked here.
            Select::make('branch_id')->label('Branch')
                ->relationship('branch', 'name', modifyQueryUsing: fn ($query) => $query
                    ->where('institute_id', TenantContext::resolveId() ?? 0)->orderBy('name'))
                ->searchable()->preload(),
            TextInput::make('teacher_code')->label('Teacher Code')->required()->maxLength(40),
            TextInput::make('name')->label('Name (English)')->required()->maxLength(150),
            TextInput::make('name_bn')->label('Name (Bengali)')->maxLength(150),
            Select::make('gender')->label('Gender')->options(Gender::options()),
            DatePicker::make('date_of_birth')->label('Date of Birth')->maxDate(now()),
            TextInput::make('phone')->label('Phone')->tel()->maxLength(30),
            TextInput::make('email')->label('Email')->email()->maxLength(150),
            TextInput::make('qualification')->label('Qualification')->maxLength(200)
                ->placeholder('e.g. B.Sc. (Hons), M.Sc. in Mathematics'),
            TextInput::make('designation')->label('Designation')->maxLength(100)
                ->placeholder('e.g. Senior Teacher'),
            TextInput::make('nid_number')->label('NID Number')->maxLength(30),
            Select::make('blood_group')->label('Blood Group')->options(BloodGroup::options()),
            TextInput::make('emergency_contact')->label('Emergency Contact')->tel()->maxLength(60)
                ->helperText('Name and phone of the person to call in an emergency.'),
            TextInput::make('bank_account')->label('Bank / Mobile Banking Account')->maxLength(100)
                ->helperText('Used for salary payment, e.g. bank account or bKash/Nagad number.'),
            Textarea::make('address')->label('Address')->rows(2),
            DatePicker::make('joined_on')->label('Joining Date'),
            FileUpload::make('photo_path')->label('Photo')->image()
                ->disk('public')->directory('teacher-photos')->maxSize(2048),
            Select::make('status')->label('Status')->options(TeacherStatus::options())
                ->default(TeacherStatus::Active->value)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')->label('Photo')->circular()->disk('public'),
                TextColumn::make('teacher_code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable()
                    ->description(fn (Teacher $record) => $record->name_bn),
                TextColumn::make('designation')->label('Designation')->searchable()->placeholder('—'),
                TextColumn::make('branch.name')->label('Branch')->placeholder('—'),
                TextColumn::make('phone')->label('Phone')->searchable()->placeholder('—'),
                TextColumn::make('qualification')->label('Qualification')->toggleable(isToggledHiddenByDefault: true)->placeholder('—'),
                TextColumn::make('blood_group')->label('Blood Group')->placeholder('—')
                    ->formatStateUsing(fn ($state) => $state ? (BloodGroup::tryFrom((string) $state)?->label() ?? $state) : null),
                TextColumn::make('nid_number')->label('NID')->searchable()->toggleable(isToggledHiddenByDefault: true)->placeholder('—'),
                TextColumn::make('joined_on')->label('Joining Date')->date('d/m/Y')->sortable()->placeholder('—'),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => $state === TeacherStatus::Active ? 'success' : 'gray')
                    ->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(TeacherStatus::options()),
                SelectFilter::make('branch_id')->label('Branch')
                    ->relationship('branch', 'name', modifyQueryUsing: fn ($query) => $query
                        ->where('institute_id', TenantContext::resolveId() ?? 0)),
                SelectFilter::make('blood_group')->label('Blood Group')->options(BloodGroup::options()),
                SelectFilter::make('designation')->label('Designation')
                    ->options(fn () => Teacher::withoutGlobalScopes()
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
            'index' => Pages\ListTeachers::route('/'),
            'create' => Pages\CreateTeacher::route('/create'),
            'edit' => Pages\EditTeacher::route('/{record}/edit'),
        ];
    }
}
