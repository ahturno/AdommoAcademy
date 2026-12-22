<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\HomeworkTask;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class ClassTaskListPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static string|\UnitEnum|null $navigationGroup = 'Homework & Class Task';
    protected static ?int $navigationSort = 20;
    protected static ?string $navigationLabel = 'Class Task List';
    protected static ?string $title = 'Class Task List & Report';
    protected static ?string $slug = 'class-task-list';
    public string $submitLabel = 'Show Report';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Select::make('batch_id')->label('Batch (empty = all)')->searchable()->options(fn () => $this->batchOptions()),
        Select::make('type')->label('Type')->options([''=>'All'] + HomeworkTask::TYPES),
        TextInput::make('month')->label('Month (YYYY-MM, empty = all)')->placeholder(now()->format('Y-m'))->maxLength(7),
    ]); }
    private function tasks() {
        return HomeworkTask::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->when($this->data['batch_id'] ?? null, fn ($q, $v) => $q->where('batch_id', $v))
            ->when($this->data['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($this->data['month'] ?? null, fn ($q, $v) => $q->where('assigned_on', 'like', $v.'%'))
            ->with(['batch'=>fn($q)=>$q->withoutGlobalScopes(),'subject'=>fn($q)=>$q->withoutGlobalScopes()])
            ->orderByDesc('assigned_on')->orderByDesc('id')->get();
    }
    public function submit(): void {
        $tasks = $this->tasks();
        $this->ok('Total '.$tasks->count().' task(s): '.$tasks->where('status','completed')->count().' completed, '
            .$tasks->where('status','assigned')->count().' assigned, '
            .$tasks->filter(fn ($t) => $t->due_on && $t->due_on->isPast() && $t->status === 'assigned')->count().' overdue.');
    }
    public function tableData(): ?array {
        $rows = $this->tasks()->map(fn ($t) => [
            HomeworkTask::TYPES[$t->type] ?? $t->type, $t->title, $t->batch?->name ?? '-', $t->subject?->name ?? '-',
            $t->assigned_on?->format('d/m/Y') ?? '-', $t->due_on?->format('d/m/Y') ?? '-',
            HomeworkTask::STATUSES[$t->status] ?? $t->status])->all();
        return ['headers'=>['Type','Title','Batch','Subject','Assigned','Due','Status'],'rows'=>$rows];
    }
}
