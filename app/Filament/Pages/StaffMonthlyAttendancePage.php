<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Hr\Models\StaffAttendance;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class StaffMonthlyAttendancePage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static string|\UnitEnum|null $navigationGroup = 'Employee Management';
    protected static ?int $navigationSort = 7;
    protected static ?string $navigationLabel = 'Staff Attendance Monthly Report';
    protected static ?string $title = 'Staff Attendance Monthly Report';
    protected static ?string $slug = 'staff-monthly-attendance';
    public string $submitLabel = 'Show Report';
    protected function defaults(): array { return ['month' => now()->format('Y-m')]; }
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        TextInput::make('month')->label('Month (YYYY-MM)')->required()->live()]); }
    public function submit(): void { $this->resultText = 'Staff Attendance Monthly Report updated.'; }
    public function tableData(): ?array {
        $month = $this->data['month'] ?? now()->format('Y-m');
        $rows = StaffAttendance::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->where('date','like',$month.'%')->with(['staff'=>fn($q)=>$q->withoutGlobalScopes()])->get()
            ->groupBy('staff_id')->map(function ($g) {
                $present = $g->filter(fn ($r) => in_array($r->status,['present','late'],true))->count();
                return [$g->first()->staff?->name ?? '-', (string)$present, (string)$g->count(),
                    $g->count() ? round($present/$g->count()*100,1).'%' : '-'];
            })->values()->all();
        return ['headers'=>['Name','Present','Total Days','Attendance %'],'rows'=>$rows];
    }
}
