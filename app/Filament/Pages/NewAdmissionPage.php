<?php

namespace App\Filament\Pages;

use App\Enums\AdmissionType;
use App\Enums\BloodGroup;
use App\Enums\Gender;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Platform\Models\ActivityLog;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class NewAdmissionPage extends BaseFormPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-plus';

    protected static string|\UnitEnum|null $navigationGroup = 'Admission Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'New Admission';

    protected static ?string $title = 'New Admission';

    protected static ?string $slug = 'new-admission';

    public string $submitLabel = 'Submit Registration';

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Student Information')->columns(2)->components([
                Select::make('batch_id')->label('Batch')->required()->searchable()->options(fn () => $this->batchOptions()),
                Select::make('admission_type')->label('Admission Type')->options(AdmissionType::options())->default('regular')->required(),
                TextInput::make('name_en')->label('Student Name (English)')->required()->maxLength(150),
                TextInput::make('name_bn')->label('Student Name (Bengali)')->maxLength(150),
                TextInput::make('father_name')->label('Father Name')->maxLength(150),
                TextInput::make('mother_name')->label('Mother Name')->maxLength(150),
                DatePicker::make('date_of_birth')->label('Date of Birth'),
                Select::make('gender')->label('Gender')->options(Gender::options()),
                Select::make('religion')->label('Religion')->options([
                    'Islam' => 'Islam', 'Hinduism' => 'Hinduism', 'Buddhism' => 'Buddhism',
                    'Christianity' => 'Christianity', 'Other' => 'Other',
                ]),
                Select::make('blood_group')->label('Blood Group')->options(BloodGroup::options()),
                TextInput::make('nationality')->label('Nationality')->default('Bangladeshi')->maxLength(80),
                TextInput::make('birth_certificate_no')->label('Birth Certificate No')->maxLength(40),
                TextInput::make('nid_number')->label('NID Number')->maxLength(30),
                TextInput::make('previous_school')->label('Previous School/College')->maxLength(200),
                FileUpload::make('photo_path')->label('Student Photo')->disk('public')->directory('student-photos')
                    ->image()->maxSize(2048),
            ]),
            Section::make('Contact & Address')->columns(2)->components([
                TextInput::make('phone')->label('Student Phone')->tel()->maxLength(30),
                TextInput::make('whatsapp_phone')->label('WhatsApp Number')->tel()->maxLength(30),
                TextInput::make('email')->label('Email')->email()->maxLength(150),
                Textarea::make('present_address')->label('Present Address'),
                Textarea::make('permanent_address')->label('Permanent Address'),
            ]),
            Section::make('Guardian Information')->columns(2)->components([
                TextInput::make('guardian_name')->label('Guardian Name')->maxLength(150),
                Select::make('guardian_relation')->label('Relation')->options([
                    'father' => 'Father', 'mother' => 'Mother', 'brother' => 'Brother',
                    'sister' => 'Sister', 'uncle' => 'Uncle', 'aunt' => 'Aunt', 'guardian' => 'Guardian',
                ])->default('guardian'),
                TextInput::make('guardian_phone')->label('Guardian Phone')->tel()->maxLength(30),
                TextInput::make('guardian_whatsapp_phone')->label('Guardian WhatsApp')->tel()->maxLength(30),
                TextInput::make('guardian_email')->label('Guardian Email')->email()->maxLength(150),
                TextInput::make('guardian_occupation')->label('Guardian Occupation')->maxLength(120),
                TextInput::make('guardian_nid_number')->label('Guardian NID Number')->maxLength(30),
                Textarea::make('guardian_address')->label('Guardian Address'),
            ]),
            Section::make('Admission Details')->columns(2)->components([
                TextInput::make('monthly_fee_amount')->label('Monthly Fee')->numeric()->prefix('Tk '),
                DatePicker::make('admission_date')->label('Admission Date')->default(now()),
                TextInput::make('referred_by')->label('Referred By')->maxLength(150),
            ]),
        ]);
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $institute = $this->institute();
        $batch = Batch::withoutGlobalScopes()->find($data['batch_id'] ?? null);
        if (! $institute || ! $batch || $batch->institute_id !== $institute->id) {
            $this->fail('Please select a batch first.');

            return;
        }

        $studentFields = [
            'name_en', 'name_bn', 'father_name', 'mother_name', 'phone', 'whatsapp_phone', 'email',
            'previous_school', 'date_of_birth', 'gender', 'religion', 'blood_group', 'nationality',
            'birth_certificate_no', 'nid_number', 'present_address', 'permanent_address',
            'admission_type', 'referred_by', 'photo_path',
        ];
        $studentData = collect($data)->only($studentFields)
            ->map(fn ($value) => $value === '' ? null : $value)->all();
        $studentData['admission_date'] = $data['admission_date'] ?? now()->toDateString();

        $guardianData = array_filter([
            'name' => $data['guardian_name'] ?? null,
            'relation' => $data['guardian_relation'] ?? 'guardian',
            'phone' => $data['guardian_phone'] ?? null,
            'whatsapp_phone' => $data['guardian_whatsapp_phone'] ?? null,
            'email' => $data['guardian_email'] ?? null,
            'occupation' => $data['guardian_occupation'] ?? null,
            'nid_number' => $data['guardian_nid_number'] ?? null,
            'address' => $data['guardian_address'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        try {
            $result = app(AdmissionService::class)->admit(
                $institute,
                $batch,
                $studentData,
                $guardianData,
                ['monthly_fee_amount' => $data['monthly_fee_amount'] ?? null],
            );
            ActivityLog::record($institute->id, 'New Admission', $result['student']->name_en.' ('.$result['student']->student_code.')');
            $this->ok('Admission complete: '.$result['student']->name_en.' — Code '.$result['student']->student_code
                .($result['warnings'] ? ' | '.implode(' ', $result['warnings']) : ''));
            $this->form->fill([]);
        } catch (\Throwable $e) {
            $this->fail($e->getMessage());
        }
    }
}
