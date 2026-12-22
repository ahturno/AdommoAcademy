<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Attendance\Models\AttendanceRecord;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class MonthlyAttendancePage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static string|\UnitEnum|null $navigationGroup = 'Student Attendance';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Monthly Attendance List';
    protected static ?string $title = 'Monthly Attendance List';
    protected static ?string $slug = 'monthly-attendance-list';
    public string $submitLabel = 'Show Report';
    protected function defaults(): array { return ['month' => now()->format('Y-m')]; }
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            TextInput::make('month')->label('Month (YYYY-MM)')->required()->live(),
            Select::make('batch_id')->label('Batch (optional)')->searchable()->live()->options(fn () => $this->batchOptions()),
        ]);
    }
    public function submit(): void { $this->resultText = 'Monthly attendance for '.($this->data['month'] ?? '').'.'; }
    public function tableData(): ?array {
        $month = $this->data['month'] ?? now()->format('Y-m');
        $records = AttendanceRecord::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->whereHas('session', fn ($q) => $q->withoutGlobalScopes()
                ->where('attendance_date','like',$month.'%')
                ->when($this->data['batch_id'] ?? null, fn ($q2) => $q2->where('batch_id',$this->data['batch_id'])))
            ->with(['student' => fn ($q) => $q->withoutGlobalScopes()])->get();
        $rows = $records->groupBy('student_id')->map(function ($group) {
            $student = $group->first()->student;
            $present = $group->filter(fn ($r) => in_array($r->status?->value ?? $r->status, ['present','late'], true))->count();
            $absent = $group->filter(fn ($r) => ($r->status?->value ?? $r->status) === 'absent')->count();
            return [$student?->student_code ?? '-', $student?->name_en ?? '-', (string)$present, (string)$absent,
                $group->count() ? round($present/$group->count()*100,1).'%' : '-'];
        })->values()->all();
        return ['headers' => ['Code','Student','Present','Absent','Attendance %'], 'rows' => $rows];
    }
}
