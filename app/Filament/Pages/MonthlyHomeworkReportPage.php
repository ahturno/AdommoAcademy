<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\HomeworkTask;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Exam\Models\ExamMark;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\FeePayment;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class MonthlyHomeworkReportPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';
    protected static string|\UnitEnum|null $navigationGroup = 'Student Reports';
    protected static ?int $navigationSort = 5;
    protected static ?string $navigationLabel = 'Monthly Homework Report';
    protected static ?string $title = 'Monthly Homework Report';
    protected static ?string $slug = 'monthly-homework-report';
    public string $submitLabel = 'Show Report';
    protected function defaults(): array { return ['month' => now()->format('Y-m')]; }
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Select::make('student_id')->label('Student')->searchable()->live()->options(fn () => $this->studentOptions()),
            TextInput::make('month')->label('Month (YYYY-MM)')->live(),
        ]);
    }
    public function submit(): void { $this->resultText = 'Monthly Homework Report updated.'; }
    private function student(): ?Student {
        $id = $this->data['student_id'] ?? null;
        return $id ? Student::withoutGlobalScopes()->find($id) : null;
    }
    public function tableData(): ?array {
        $student = $this->student(); $month = $this->data['month'] ?? now()->format('Y-m');
        if ('MonthlyHomeworkReportPage' === 'MonthlyHomeworkReportPage') {
            $rows = HomeworkTask::withoutGlobalScopes()
                ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
                ->where('assigned_on','like',$month.'%')
                ->with(['batch' => fn ($q) => $q->withoutGlobalScopes(),'subject' => fn ($q) => $q->withoutGlobalScopes()])
                ->orderBy('assigned_on')->get()
                ->map(fn ($h) => [(string)$h->assigned_on, $h->batch?->name ?? '-', $h->subject?->name ?? '-', $h->title, $h->status ?? '-'])->all();
            return ['headers' => ['Date','Batch','Subject','Homework','Status'], 'rows' => $rows];
        }
        if (! $student) return null;
        if ('MonthlyHomeworkReportPage' === 'PaymentReportsPage') {
            $rows = FeePayment::withoutGlobalScopes()->where('student_id',$student->id)->orderByDesc('id')->get()
                ->map(fn ($p) => [(string)($p->paid_on ?? $p->created_at?->format('d/m/Y')), 'Tk '.number_format((float)$p->amount,2), $p->method?->label() ?? (string)$p->method, $p->status?->label() ?? (string)$p->status])->all();
            $due = (float) FeeInvoice::withoutGlobalScopes()->where('student_id',$student->id)->sum('due_amount');
            $rows[] = ['Total Due','','Tk '.number_format($due,2),''];
            return ['headers' => ['Date','Amount','Method','Status'], 'rows' => $rows];
        }
        if ('MonthlyHomeworkReportPage' === 'AttendanceReportsPage' || 'MonthlyHomeworkReportPage' === 'MonthlyReportCardPage') {
            $records = AttendanceRecord::withoutGlobalScopes()->where('student_id',$student->id)
                ->whereHas('session', fn ($q) => $q->withoutGlobalScopes()->where('attendance_date','like',$month.'%'))->get();
            $present = $records->filter(fn ($r) => in_array($r->status?->value ?? $r->status,['present','late'],true))->count();
            $rows = [['Attendance', $present.' / '.$records->count().' days',
                $records->count() ? round($present/$records->count()*100,1).'%' : '-']];
            if ('MonthlyHomeworkReportPage' === 'MonthlyReportCardPage') {
                $due = (float) FeeInvoice::withoutGlobalScopes()->where('student_id',$student->id)->sum('due_amount');
                $rows[] = ['Fee Due','Tk '.number_format($due,2),''];
                $marks = ExamMark::withoutGlobalScopes()->where('student_id',$student->id)->get();
                $rows[] = ['Exam Marks Total', (string)$marks->sum('total_marks'), $marks->count().' subject(s)'];
            }
            return ['headers' => ['Item','Value','Note'], 'rows' => $rows];
        }
        $rows = ExamMark::withoutGlobalScopes()->where('student_id',$student->id)
            ->with(['paper' => fn ($q) => $q->withoutGlobalScopes()->with(['exam'=>fn($e)=>$e->withoutGlobalScopes(),'subject'=>fn($s)=>$s->withoutGlobalScopes()])])
            ->get()->map(fn ($m) => [$m->paper?->exam?->name ?? '-', $m->paper?->subject?->name ?? '-',
                (string)$m->total_marks, (string)($m->paper?->full_marks ?? '-')])->all();
        return ['headers' => ['Exam','Subject','Marks','Full Marks'], 'rows' => $rows];
    }
}
