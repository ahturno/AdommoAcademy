<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Hr\Models\TeacherAttendance;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class TeacherMonthlyAttendancePage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static string|\UnitEnum|null $navigationGroup = 'Teachers Management';
    protected static ?int $navigationSort = 7;
    protected static ?string $navigationLabel = 'Teacher Monthly Attendance Report';
    protected static ?string $title = 'Teacher Monthly Attendance Report';
    protected static ?string $slug = 'teacher-monthly-attendance';
    public string $submitLabel = 'Show Report';
    protected function defaults(): array { return ['month' => now()->format('Y-m')]; }
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        TextInput::make('month')->label('Month (YYYY-MM)')->required()->live()]); }
    public function submit(): void { $this->resultText = 'Teacher Monthly Attendance Report updated.'; }
    public function tableData(): ?array {
        $month = $this->data['month'] ?? now()->format('Y-m');
        $rows = TeacherAttendance::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->where('date','like',$month.'%')->with(['teacher'=>fn($q)=>$q->withoutGlobalScopes()])->get()
            ->groupBy('teacher_id')->map(function ($g) {
                $present = $g->filter(fn ($r) => in_array($r->status,['present','late'],true))->count();
                return [$g->first()->teacher?->name ?? '-', (string)$present, (string)$g->count(),
                    $g->count() ? round($present/$g->count()*100,1).'%' : '-'];
            })->values()->all();
        return ['headers'=>['Name','Present','Total Days','Attendance %'],'rows'=>$rows];
    }
}
