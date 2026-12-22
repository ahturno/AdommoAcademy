<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Platform\Models\ActivityLog;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class NewAdmissionPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-plus';
    protected static string|\UnitEnum|null $navigationGroup = 'Admission Management';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'New Admission';
    protected static ?string $title = 'New Admission';
    protected static ?string $slug = 'new-admission';
    public string $submitLabel = 'Submit Registration';
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Select::make('batch_id')->label('Batch')->required()->searchable()->options(fn () => $this->batchOptions()),
            TextInput::make('name_en')->label('Student Name (English)')->required()->maxLength(150),
            TextInput::make('name_bn')->label('Student Name (Bengali)')->maxLength(150),
            TextInput::make('phone')->label('Student Phone')->tel()->maxLength(30),
            TextInput::make('whatsapp_phone')->label('WhatsApp Number')->tel()->maxLength(30),
            TextInput::make('previous_school')->label('Previous School/College')->maxLength(200),
            DatePicker::make('date_of_birth')->label('Date of Birth'),
            Select::make('gender')->label('Gender')->options(['male'=>'Male','female'=>'Female','other'=>'Other']),
            Textarea::make('present_address')->label('Present Address'),
            TextInput::make('guardian_name')->label('Guardian Name')->maxLength(150),
            TextInput::make('guardian_phone')->label('Guardian Phone')->tel()->maxLength(30),
            TextInput::make('monthly_fee_amount')->label('Monthly Fee')->numeric()->prefix('Tk '),
            DatePicker::make('admission_date')->label('Admission Date')->default(now()),
            TextInput::make('referred_by')->label('Referred By')->maxLength(150),
        ]);
    }
    public function submit(): void {
        $data = $this->form->getState();
        $institute = $this->institute(); $batch = Batch::withoutGlobalScopes()->find($data['batch_id'] ?? null);
        if (! $institute || ! $batch) { $this->fail('Please select a batch first.'); return; }
        try {
            $result = app(AdmissionService::class)->admit($institute, $batch, [
                'name_en' => $data['name_en'], 'name_bn' => $data['name_bn'] ?? null,
                'phone' => $data['phone'] ?? null, 'whatsapp_phone' => $data['whatsapp_phone'] ?? null,
                'previous_school' => $data['previous_school'] ?? null, 'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null, 'present_address' => $data['present_address'] ?? null,
                'admission_date' => $data['admission_date'] ?? now()->toDateString(), 'referred_by' => $data['referred_by'] ?? null,
            ], ['name' => $data['guardian_name'] ?? null, 'phone' => $data['guardian_phone'] ?? null],
            ['monthly_fee_amount' => $data['monthly_fee_amount'] ?? null]);
            ActivityLog::record($institute->id, 'New Admission', $result['student']->name_en.' ('.$result['student']->student_code.')');
            $this->ok('Admission complete: '.$result['student']->name_en.' — Code '.$result['student']->student_code
                .($result['warnings'] ? ' | '.implode(' ', $result['warnings']) : ''));
            $this->form->fill([]);
        } catch (\Throwable $e) { $this->fail($e->getMessage()); }
    }
}
