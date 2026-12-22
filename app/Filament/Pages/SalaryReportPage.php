<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Hr\Models\AdvanceSalary;
use App\Modules\Hr\Models\SalaryRecord;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class SalaryReportPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
    protected static string|\UnitEnum|null $navigationGroup = 'Salary';
    protected static ?int $navigationSort = 10;
    protected static ?string $navigationLabel = 'Teacher/Staff Salary Report';
    protected static ?string $title = 'Teacher/Staff Salary Report';
    protected static ?string $slug = 'salary-report';
    public string $submitLabel = 'Show Report';
    protected function defaults(): array { return ['month' => now()->format('Y-m')]; }
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        TextInput::make('month')->label('Month (YYYY-MM)')->required()->maxLength(7)->placeholder(now()->format('Y-m')),
    ]); }
    private function records() {
        return SalaryRecord::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->where('salary_month', $this->data['month'] ?? now()->format('Y-m'))
            ->with(['teacher'=>fn($q)=>$q->withoutGlobalScopes()])->get();
    }
    private function advances() {
        return AdvanceSalary::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->where('month', $this->data['month'] ?? now()->format('Y-m'))->get();
    }
    public function submit(): void {
        $records = $this->records(); $advances = $this->advances();
        $this->ok('Month '.($this->data['month'] ?? '-').': net salary Tk '.number_format((float) $records->sum('net_amount'), 2)
            .', paid Tk '.number_format((float) $records->sum('paid_amount'), 2)
            .', due Tk '.number_format((float) $records->sum(fn ($r) => $r->dueAmount()), 2)
            .'; advance (teacher+staff) Tk '.number_format((float) $advances->sum('amount'), 2).'.');
    }
    public function tableData(): ?array {
        $rows = $this->records()->map(fn ($r) => [
            $r->teacher?->name ?? '-', 'Teacher', $r->salary_month,
            'Tk '.number_format((float) $r->base_amount, 2),
            'Tk '.number_format((float) $r->bonus_amount, 2),
            'Tk '.number_format((float) $r->deduction_amount, 2),
            'Tk '.number_format((float) $r->net_amount, 2),
            'Tk '.number_format((float) $r->paid_amount, 2),
            'Tk '.number_format($r->dueAmount(), 2),
            $r->status?->label() ?? (string) $r->status])->all();
        foreach ($this->advances() as $a) {
            $rows[] = [$a->person_name ?? '-', ucfirst($a->person_type).' (Advance)', $a->month,
                '-', '-', '-', 'Tk '.number_format((float) $a->amount, 2), '-', '-', ucfirst($a->status)];
        }
        return ['headers'=>['Name','Type','Month','Basic','Bonus','Deduction','Net / Advance','Paid','Due','Status'],'rows'=>$rows];
    }
}
