<?php
namespace App\Filament\Pages;
use App\Enums\StudentStatus;
use App\Filament\Support\BaseFormPage;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Services\AdmissionService;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
class DeactiveListPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-no-symbol';
    protected static string|\UnitEnum|null $navigationGroup = 'Student Details';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Deactive List';
    protected static ?string $title = 'Deactive List';
    protected static ?string $slug = 'deactive-list';
    public string $submitLabel = 'Reactivate Student';
    private function deactiveQuery() {
        return Student::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id', $this->instituteId()))
            ->whereIn('status', [StudentStatus::Deactivated, StudentStatus::Inactive]);
    }
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Select::make('student_id')->label('Deactive Student')->searchable()
                ->options(fn () => $this->deactiveQuery()->orderBy('name_en')->get()
                    ->mapWithKeys(fn ($s) => [$s->id => $s->name_en.' ('.$s->student_code.')'])->all()),
        ]);
    }
    public function submit(): void {
        $id = $this->form->getState()['student_id'] ?? null;
        $student = $id ? $this->deactiveQuery()->find($id) : null;
        if (! $student) { $this->fail('Select a deactive student to reactivate.'); return; }
        app(AdmissionService::class)->reactivate($student);
        $this->ok($student->name_en.' is active again. Enroll them into a batch from Admission List / Batch Transfer.');
        $this->form->fill([]);
    }
    public function tableData(): ?array {
        $rows = $this->deactiveQuery()->orderBy('name_en')->get()
            ->map(fn ($s) => [$s->student_code, $s->name_en, $s->phone ?? '-', $s->status?->label() ?? '-', $s->deactivated_at?->format('d/m/Y') ?? '-', $s->deactivation_reason ?? '-'])->all();
        return ['headers' => ['Code','Name','Phone','Status','Deactivated On','Reason'], 'rows' => $rows];
    }
}
