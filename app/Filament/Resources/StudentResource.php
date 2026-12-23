<?php

namespace App\Filament\Resources;

use App\Enums\AdmissionType;
use App\Enums\BloodGroup;
use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Filament\Resources\StudentResource\Pages;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Services\AdmissionService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user';

    protected static string|\UnitEnum|null $navigationGroup = 'Student Details';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Student';

    protected static ?string $pluralModelLabel = 'Students';

    protected static ?string $navigationLabel = 'Students List';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            Select::make('branch_id')->label('Branch')->relationship('branch', 'name')->required()->searchable()->preload(),
            TextInput::make('student_code')->label('Student Code')->required()->maxLength(40)
                ->helperText('Created automatically by AdmissionService during regular admission.'),
            TextInput::make('name_en')->label('Name (English)')->required()->maxLength(150),
            TextInput::make('name_bn')->label('Name (Bengali)')->maxLength(150),
            TextInput::make('father_name')->label('Father Name')->maxLength(150),
            TextInput::make('mother_name')->label('Mother Name')->maxLength(150),
            Select::make('gender')->label('Gender')->options(Gender::options()),
            DatePicker::make('date_of_birth')->label('Date of Birth'),
            Select::make('religion')->label('Religion')->options([
                'Islam' => 'Islam', 'Hinduism' => 'Hinduism', 'Buddhism' => 'Buddhism',
                'Christianity' => 'Christianity', 'Other' => 'Other',
            ]),
            Select::make('blood_group')->label('Blood Group')->options(BloodGroup::options()),
            TextInput::make('nationality')->label('Nationality')->maxLength(80),
            TextInput::make('birth_certificate_no')->label('Birth Certificate No')->maxLength(40),
            TextInput::make('nid_number')->label('NID Number')->maxLength(30),
            TextInput::make('phone')->label('Phone')->tel()->maxLength(30),
            TextInput::make('whatsapp_phone')->label('WhatsApp Number')->tel()->maxLength(30),
            TextInput::make('email')->label('Email')->email()->maxLength(150),
            Textarea::make('present_address')->label('Present Address'),
            Textarea::make('permanent_address')->label('Permanent Address'),
            TextInput::make('previous_school')->label('Previous School/College')->maxLength(200),
            DatePicker::make('admission_date')->label('Admission Date')->required()->default(now()),
            Select::make('admission_type')->label('Admission Type')->options(AdmissionType::options())->default('regular')->required(),
            Select::make('status')->label('Status')->options(StudentStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student_code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name_en')->label('Name')->searchable()->sortable(),
                TextColumn::make('name_bn')->label('Bengali Name')->searchable(),
                TextColumn::make('phone')->label('Phone')->searchable(),
                TextColumn::make('gender')->label('Gender')->formatStateUsing(fn ($state) => $state?->label())->toggleable(),
                TextColumn::make('branch.name')->label('Branch'),
                TextColumn::make('admission_date')->label('Admission Date')->date()->sortable()->toggleable(),
                TextColumn::make('admission_type')->label('Admission Type')->formatStateUsing(fn ($state) => $state?->label())->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => $state === StudentStatus::Active ? 'success' : 'warning')
                    ->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(StudentStatus::options()),
                SelectFilter::make('branch_id')->label('Branch')->relationship('branch', 'name'),
                SelectFilter::make('gender')->label('Gender')->options(Gender::options()),
                SelectFilter::make('admission_type')->label('Admission Type')->options(AdmissionType::options()),
                Filter::make('admission_date')
                    ->label('Admission Date')
                    ->schema([
                        DatePicker::make('admission_from')->label('From'),
                        DatePicker::make('admission_until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['admission_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('admission_date', '>=', $date))
                            ->when($data['admission_until'] ?? null, fn (Builder $q, $date) => $q->whereDate('admission_date', '<=', $date));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['admission_from'] ?? null) {
                            $indicators[] = 'Admitted from '.\Illuminate\Support\Carbon::parse($data['admission_from'])->format('d M Y');
                        }
                        if ($data['admission_until'] ?? null) {
                            $indicators[] = 'Admitted until '.\Illuminate\Support\Carbon::parse($data['admission_until'])->format('d M Y');
                        }

                        return $indicators;
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('View'),
                Action::make('admissionPdf')->label('Admission Form PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn ($record) => route('documents.student-admission', $record->id))
                    ->openUrlInNewTab(),
                Action::make('admissionPrint')->label('Print Admission Form')
                    ->icon('heroicon-o-printer')
                    ->url(fn ($record) => route('documents.student-admission', $record->id).'?print=1')
                    ->openUrlInNewTab(),
                EditAction::make()->label('Edit'),
                Action::make('deactivate')
                    ->label('Deactivate')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Deactivate this student?')
                    ->modalDescription('The student will be removed from the batch, but the old history will remain. They can be made active again later.')
                    ->visible(fn (Student $record) => $record->status === StudentStatus::Active)
                    ->action(function (Student $record) {
                        app(AdmissionService::class)->deactivate($record);
                        Notification::make()->title('Student deactivated')->success()->send();
                    }),
                Action::make('reactivate')
                    ->label('Reactivate')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Student $record) => $record->status !== StudentStatus::Active)
                    ->action(function (Student $record) {
                        app(AdmissionService::class)->reactivate($record);
                        Notification::make()->title('Student reactivated')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudents::route('/'),
            'create' => Pages\CreateStudent::route('/create'),
            'view' => Pages\ViewStudent::route('/{record}'),
            'edit' => Pages\EditStudent::route('/{record}/edit'),
        ];
    }
}
