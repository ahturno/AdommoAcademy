<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Subject;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
class ManageSubjectsPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';
    protected static string|\UnitEnum|null $navigationGroup = 'Student Details';
    protected static ?int $navigationSort = 5;
    protected static ?string $navigationLabel = 'Manage Subjects';
    protected static ?string $title = 'Manage Subjects';
    protected static ?string $slug = 'manage-subjects';
    public string $submitLabel = 'Save Subjects';
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Select::make('batch_id')->label('Batch')->required()->searchable()->live()
                ->options(fn () => $this->batchOptions())
                ->afterStateUpdated(function ($state, \Filament\Schemas\Components\Utilities\Set $set) {
                    $batch = $state ? Batch::withoutGlobalScopes()->find($state) : null;
                    $set('subject_ids', $batch ? $batch->subjects()->withoutGlobalScopes()->pluck('subjects.id')->all() : []);
                }),
            CheckboxList::make('subject_ids')->label('Subjects for this batch')->columns(3)
                ->options(fn () => Subject::withoutGlobalScopes()
                    ->when($this->instituteId(), fn ($q) => $q->where('institute_id', $this->instituteId()))
                    ->orderBy('name')->pluck('name','id')->all()),
        ]);
    }
    public function submit(): void {
        $data = $this->form->getState();
        $batch = Batch::withoutGlobalScopes()->find($data['batch_id'] ?? null);
        if (! $batch) { $this->fail('Select a batch first.'); return; }
        $ids = collect($data['subject_ids'] ?? [])
            ->mapWithKeys(fn ($id) => [$id => ['institute_id' => $batch->institute_id]])->all();
        $batch->subjects()->sync($ids);
        $this->ok('Subjects saved for '.$batch->name.' ('.count($ids).' subject(s)).');
    }
    public function tableData(): ?array {
        $rows = Batch::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id', $this->instituteId()))
            ->with(['subjects' => fn ($q) => $q->withoutGlobalScopes()])->orderBy('name')->get()
            ->map(fn ($b) => [$b->name, $b->subjects->pluck('name')->implode(', ') ?: '-'])->all();
        return ['headers' => ['Batch','Subjects'], 'rows' => $rows];
    }
}
