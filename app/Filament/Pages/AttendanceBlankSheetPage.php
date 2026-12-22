<?php
namespace App\Filament\Pages;
use App\Enums\EnrollmentStatus;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\Batch;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
class AttendanceBlankSheetPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-printer';
    protected static string|\UnitEnum|null $navigationGroup = 'Student Attendance';
    protected static ?int $navigationSort = 4;
    protected static ?string $navigationLabel = 'Download Attendance Blank Sheet';
    protected static ?string $title = 'Attendance Blank Sheet';
    protected static ?string $slug = 'attendance-blank-sheet';
    public string $submitLabel = 'Show Sheet';
    protected function defaults(): array { return ['date' => now()->toDateString()]; }
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Select::make('batch_id')->label('Batch')->required()->searchable()->live()->options(fn () => $this->batchOptions()),
            DatePicker::make('date')->label('Date')->live(),
        ]);
    }
    public function submit(): void { $this->resultText = 'Press Ctrl+P to print this blank attendance sheet.'; }
    public function tableData(): ?array {
        $batchId = $this->data['batch_id'] ?? null;
        if (! $batchId) return null;
        $batch = Batch::withoutGlobalScopes()->find($batchId);
        if (! $batch) return null;
        $rows = $batch->enrollments()->withoutGlobalScopes()->where('status', EnrollmentStatus::Active)
            ->with(['student' => fn ($q) => $q->withoutGlobalScopes()])->orderBy('roll_number')->get()
            ->map(fn ($e) => [(string)($e->roll_number ?? '-'), $e->student?->name_en ?? '-', $e->student?->student_code ?? '-', 'P / A / L', ''])->all();
        return ['headers' => ['Roll','Student','Code','Present/Absent/Late','Remarks'], 'rows' => $rows];
    }
}
