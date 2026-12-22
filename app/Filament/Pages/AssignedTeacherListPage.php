<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Hr\Models\TeacherAssignment;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
class AssignedTeacherListPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';
    protected static string|\UnitEnum|null $navigationGroup = 'Teachers Management';
    protected static ?int $navigationSort = 5;
    protected static ?string $navigationLabel = 'List Of Assigned Teacher';
    protected static ?string $title = 'List Of Assigned Teacher';
    protected static ?string $slug = 'assigned-teacher-list';
    public string $submitLabel = 'Show List';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Select::make('batch_id')->label('Batch (empty = all)')->searchable()->options(fn () => $this->batchOptions()),
        Select::make('status')->label('Status')->options([''=>'All','active'=>'Active','inactive'=>'Inactive'])->default('active'),
    ]); }
    protected function defaults(): array { return ['status' => 'active']; }
    private function assignments() {
        return TeacherAssignment::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->when($this->data['batch_id'] ?? null, fn ($q, $v) => $q->where('batch_id', $v))
            ->when($this->data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->with(['teacher'=>fn($q)=>$q->withoutGlobalScopes(),'batch'=>fn($q)=>$q->withoutGlobalScopes(),'subject'=>fn($q)=>$q->withoutGlobalScopes()])
            ->orderBy('batch_id')->get();
    }
    public function submit(): void { $this->ok('Total '.$this->assignments()->count().' teacher assignment(s).'); }
    public function tableData(): ?array {
        $rows = $this->assignments()->map(fn ($a) => [
            $a->teacher?->name ?? '-', $a->batch?->name ?? '-', $a->subject?->name ?? '-',
            $a->payment_type?->label() ?? (string) $a->payment_type,
            $a->rate_amount !== null ? 'Tk '.number_format((float) $a->rate_amount, 2) : '-',
            $a->starts_on?->format('d/m/Y') ?? '-', ucfirst((string) $a->status)])->all();
        return ['headers'=>['Teacher','Batch','Subject','Payment Type','Rate','Start Date','Status'],'rows'=>$rows];
    }
}
