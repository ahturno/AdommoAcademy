<?php

namespace App\Filament\Pages;

use App\Enums\AttendanceStatus;
use App\Modules\Academic\Models\Batch;
use App\Modules\Attendance\Services\AttendanceService;
use App\Support\TenantContext;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Mark attendance: everyone is present by default; only absent/late students
 * need to be ticked. Absence queues an SMS to the guardian (log mode).
 */
class MarkAttendancePage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';

    protected static string|\UnitEnum|null $navigationGroup = 'Student Attendance';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Mark Attendance';

    protected static ?string $title = 'Mark Attendance';

    protected static ?string $slug = 'mark-attendance';

    protected string $view = 'filament.pages.mark-attendance';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'attendance_date' => now()->toDateString(),
            'send_absent_sms' => true,
            'absent_student_ids' => [],
            'late_student_ids' => [],
        ]);
    }

    /** @return array<int, string> student_id => name (with roll) */
    private function rosterOptions(?int $batchId): array
    {
        if (! $batchId) {
            return [];
        }
        $batch = Batch::withoutGlobalScopes()->find($batchId);
        if (! $batch) {
            return [];
        }

        return app(AttendanceService::class)->batchRoster($batch)
            ->mapWithKeys(fn ($enrollment) => [
                $enrollment->student_id => ($enrollment->roll_number ? "Roll {$enrollment->roll_number} — " : '')
                    .($enrollment->student->name_bn ?: $enrollment->student->name_en),
            ])->all();
    }

    /** Tick every roster student as absent (late list cleared). */
    public function markAllAbsent(): void
    {
        $batchId = $this->data['batch_id'] ?? null;
        $this->data['absent_student_ids'] = $batchId
            ? array_map('strval', array_keys($this->rosterOptions((int) $batchId)))
            : [];
        $this->data['late_student_ids'] = [];
    }

    /** Clear absent/late ticks so everyone is marked present. */
    public function markAllPresent(): void
    {
        $this->data['absent_student_ids'] = [];
        $this->data['late_student_ids'] = [];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('batch_id')->label('Batch')->required()->live()->searchable()
                    ->options(fn () => Batch::withoutGlobalScopes()
                        ->when(TenantContext::resolveId(), fn ($q, $id) => $q->where('institute_id', $id))
                        ->orderBy('name')->pluck('name', 'id'))
                    ->afterStateUpdated(function ($state, \Filament\Schemas\Components\Utilities\Set $set) {
                        $set('absent_student_ids', []);
                        $set('late_student_ids', []);
                    }),
                DatePicker::make('attendance_date')->label('Date')->required()->default(now()),
                Placeholder::make('roster_count')->label('Students in Batch')
                    ->content(function (Get $get): string {
                        $batchId = $get('batch_id') ? (int) $get('batch_id') : null;
                        if (! $batchId) {
                            return 'Select a batch to load the student list.';
                        }
                        $count = count($this->rosterOptions($batchId));

                        return $count === 0
                            ? 'No active students in this batch.'
                            : "{$count} student(s) loaded. Everyone is present unless ticked absent/late below.";
                    }),
                CheckboxList::make('absent_student_ids')->label('Absent Students (tick)')
                    ->options(fn (Get $get) => $this->rosterOptions($get('batch_id') ? (int) $get('batch_id') : null))
                    ->bulkToggleable()
                    ->hintActions([
                        Action::make('markAllPresent')->label('Mark All Present')
                            ->icon('heroicon-o-check-circle')->color('success')
                            ->action(fn () => $this->markAllPresent()),
                        Action::make('markAllAbsent')->label('Mark All Absent')
                            ->icon('heroicon-o-x-circle')->color('danger')
                            ->action(fn () => $this->markAllAbsent()),
                    ])
                    ->helperText('Everyone else will be marked present. Select a batch to load the student list.'),
                CheckboxList::make('late_student_ids')->label('Late Students (tick)')
                    ->options(fn (Get $get) => $this->rosterOptions($get('batch_id') ? (int) $get('batch_id') : null))
                    ->bulkToggleable(),
                Toggle::make('send_absent_sms')->label('Send SMS to guardian if absent (queue)')->default(true),
            ]);
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $batch = Batch::withoutGlobalScopes()->findOrFail($data['batch_id']);
        $service = app(AttendanceService::class);
        $roster = $service->batchRoster($batch);

        if ($roster->isEmpty()) {
            Notification::make()->title('No active students in this batch')->warning()->send();

            return;
        }

        $absent = array_map('intval', $data['absent_student_ids'] ?? []);
        $late = array_map('intval', $data['late_student_ids'] ?? []);
        $statusByStudentId = [];
        foreach ($roster as $enrollment) {
            $statusByStudentId[$enrollment->student_id] = match (true) {
                in_array($enrollment->student_id, $absent, true) => AttendanceStatus::Absent,
                in_array($enrollment->student_id, $late, true) => AttendanceStatus::Late,
                default => AttendanceStatus::Present,
            };
        }

        try {
            $result = $service->markAttendance($batch, $data['attendance_date'], $statusByStudentId, [
                'taken_by' => auth()->id(),
                'send_absent_sms' => (bool) ($data['send_absent_sms'] ?? true),
            ]);
        } catch (\DomainException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        $absentCount = $result['records']->filter(fn ($r) => $r->status === AttendanceStatus::Absent)->count();
        Notification::make()
            ->title("Attendance submitted: {$result['records']->count()} students in total, {$absentCount} absent")
            ->body(implode(' ', array_merge(
                $result['sms_queued'] ? ["Absence SMS queued: {$result['sms_queued']} (log mode if no gateway)."] : [],
                $result['warnings'],
            )) ?: null)
            ->success()->send();
    }
}
