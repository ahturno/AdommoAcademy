<?php
namespace App\Filament\Support;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Subject;
use App\Modules\Admission\Models\Student;
use App\Modules\Platform\Models\Institute;
use App\Support\TenantContext;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/** Shared base for CoachingSheba-style option pages (own code). */
abstract class BaseFormPage extends Page implements HasForms
{
    use InteractsWithForms;
    protected string $view = 'filament.pages.simple-form';
    public ?array $data = [];
    public ?string $resultText = null;
    public string $submitLabel = 'Save';

    public function mount(): void { $this->form->fill($this->defaults()); }
    protected function defaults(): array { return []; }
    /** @return array<string,string> label => url */
    public function downloadLinks(): array { return []; }
    abstract public function submit(): void;

    protected function instituteId(): ?int
    {
        return TenantContext::resolveId();
    }
    protected function institute(): ?Institute
    {
        $id = $this->instituteId();
        return $id ? Institute::withoutGlobalScopes()->find($id) : null;
    }
    protected function batchOptions(): array
    {
        return Batch::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id', $this->instituteId()))
            ->orderBy('name')->pluck('name', 'id')->all();
    }
    protected function subjectOptions(): array
    {
        return Subject::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id', $this->instituteId()))
            ->orderBy('name')->pluck('name', 'id')->all();
    }
    protected function studentOptions(bool $activeOnly = false): array
    {
        return Student::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id', $this->instituteId()))
            ->when($activeOnly, fn ($q) => $q->where('status', 'active'))
            ->orderBy('name_en')->get()
            ->mapWithKeys(fn ($s) => [$s->id => $s->name_en.' ('.$s->student_code.')'])->all();
    }
    protected function ok(string $message): void
    {
        $this->resultText = $message;
        Notification::make()->title($message)->success()->send();
    }
    protected function fail(string $message): void
    {
        $this->resultText = $message;
        Notification::make()->title($message)->danger()->send();
    }
    /** @return array{headers: list<string>, rows: list<list<string>>, ids?: list<int>}|null */
    public function tableData(): ?array { return null; }
    /** Row delete for pages that return ids in tableData(); tenant-scoped in each page. */
    public function deleteRecord(int $id): void { $this->fail('Delete is not available here.'); }
}
