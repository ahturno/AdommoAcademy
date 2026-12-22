<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\Branch;
use App\Modules\Admission\Models\Student;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
class BranchAddStudentsPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office';
    protected static string|\UnitEnum|null $navigationGroup = 'Branch Management';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Branch Add Students';
    protected static ?string $title = 'Branch Add Students';
    protected static ?string $slug = 'branch-add-students';
    public string $submitLabel = 'Assign to Branch';
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Select::make('branch_id')->label('Branch')->required()->searchable()
                ->options(fn () => Branch::withoutGlobalScopes()
                    ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
                    ->orderBy('name')->pluck('name','id')->all()),
            CheckboxList::make('student_ids')->label('Students')->columns(2)->searchable()
                ->options(fn () => $this->studentOptions(true)),
        ]);
    }
    public function submit(): void {
        $data = $this->form->getState();
        $branch = Branch::withoutGlobalScopes()->find($data['branch_id'] ?? null);
        if (! $branch) { $this->fail('Select a branch first.'); return; }
        $count = Student::withoutGlobalScopes()->whereIn('id', $data['student_ids'] ?? [])
            ->where('institute_id', $branch->institute_id)->update(['branch_id' => $branch->id]);
        $this->ok("{$count} student(s) assigned to {$branch->name}.");
    }
    public function tableData(): ?array {
        $rows = Branch::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->orderBy('name')->get()
            ->map(fn ($b) => [$b->name, (string) Student::withoutGlobalScopes()->where('branch_id',$b->id)->where('status','active')->count()])->all();
        return ['headers' => ['Branch','Active Students'], 'rows' => $rows];
    }
}
