<?php
namespace App\Filament\Pages;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Exam\Models\ExamMark;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\FeePayment;
use App\Support\TenantContext;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

/** One-student summary: attendance %, fee due and exam results. */
class StudentReportsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static string|\UnitEnum|null $navigationGroup = 'Student Reports';
    protected static ?int $navigationSort = 47;
    protected static ?string $navigationLabel = 'Student Report';
    protected static ?string $title = 'Student Report';
    protected static ?string $slug = 'student-reports';
    protected string $view = 'filament.pages.student-reports';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([]);
    }

    private function instituteId(): ?int
    {
        return TenantContext::id() ?? auth()->user()?->institute_id;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Select::make('student_id')->label('Student')->searchable()->live()
                ->options(fn () => Student::withoutGlobalScopes()
                    ->when($this->instituteId(), fn ($q) => $q->where('institute_id', $this->instituteId()))
                    ->orderBy('name_en')->pluck('name_en', 'id')->all()),
        ]);
    }

    /** @return array<string, mixed>|null */
    public function report(): ?array
    {
        $studentId = $this->data['student_id'] ?? null;
        if (! $studentId) {
            return null;
        }
        $student = Student::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id', $this->instituteId()))
            ->find($studentId);
        if (! $student) {
            return null;
        }

        $attendance = AttendanceRecord::withoutGlobalScopes()
            ->where('institute_id', $student->institute_id)
            ->where('student_id', $student->id)->get();
        $present = $attendance->filter(fn ($r) => in_array($r->status?->value ?? $r->status, ['present', 'late'], true))->count();

        $results = ExamMark::withoutGlobalScopes()
            ->where('institute_id', $student->institute_id)
            ->where('student_id', $student->id)
            ->with(['paper' => fn ($q) => $q->withoutGlobalScopes()
                ->with(['exam' => fn ($e) => $e->withoutGlobalScopes(),
                        'subject' => fn ($s) => $s->withoutGlobalScopes()])])
            ->get()
            ->groupBy(fn ($mark) => $mark->paper?->exam?->name ?? 'Exam')
            ->map(fn ($marks, $examName) => [
                'exam' => $examName,
                'total' => (float) $marks->sum('total_marks'),
                'full' => (float) $marks->sum(fn ($m) => $m->paper?->full_marks ?? 0),
                'subjects' => $marks->count(),
            ])->values();

        return [
            'student' => $student,
            'attendance_total' => $attendance->count(),
            'attendance_present' => $present,
            'attendance_percent' => $attendance->count() > 0
                ? round($present / $attendance->count() * 100, 2) : 0.0,
            'fee_due' => (float) FeeInvoice::withoutGlobalScopes()
                ->where('institute_id', $student->institute_id)
                ->where('student_id', $student->id)->sum('due_amount'),
            'fee_paid' => (float) FeePayment::withoutGlobalScopes()
                ->where('institute_id', $student->institute_id)
                ->where('student_id', $student->id)
                ->where('status', 'completed')->sum('amount'),
            'results' => $results,
        ];
    }
}
