<?php

namespace App\Filament\Pages;

use App\Enums\AttendanceStatus;
use App\Modules\Academic\Models\Batch;
use App\Modules\Attendance\Services\AttendanceService;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * উপস্থিতি নেওয়া: সবাই উপস্থিত ধরে শুধু অনুপস্থিত/দেরি করা শিক্ষার্থী
 * টিক দিলেই হবে। অনুপস্থিত হলে অভিভাবককে SMS queue হবে (log mode)।
 */
class MarkAttendancePage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';

    protected static string|\UnitEnum|null $navigationGroup = 'উপস্থিতি';

    protected static ?int $navigationSort = 31;

    protected static ?string $navigationLabel = 'উপস্থিতি নিন';

    protected static ?string $title = 'উপস্থিতি নিন';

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

    /** @return array<int, string> student_id => নাম (rollসহ) */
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
                $enrollment->student_id => ($enrollment->roll_number ? "রোল {$enrollment->roll_number} — " : '')
                    .($enrollment->student->name_bn ?: $enrollment->student->name_en),
            ])->all();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('batch_id')->label('ব্যাচ')->required()->live()->searchable()
                    ->options(fn () => Batch::withoutGlobalScopes()->pluck('name', 'id'))
                    ->afterStateUpdated(function ($state, \Filament\Schemas\Components\Utilities\Set $set) {
                        $set('absent_student_ids', []);
                        $set('late_student_ids', []);
                    }),
                DatePicker::make('attendance_date')->label('তারিখ')->required()->default(now()),
                CheckboxList::make('absent_student_ids')->label('অনুপস্থিত শিক্ষার্থী (টিক দিন)')
                    ->options(fn (Get $get) => $this->rosterOptions($get('batch_id') ? (int) $get('batch_id') : null))
                    ->helperText('বাকি সবাই উপস্থিত ধরা হবে। ব্যাচ বাছলে শিক্ষার্থীর তালিকা আসবে।'),
                CheckboxList::make('late_student_ids')->label('দেরিতে এসেছে (টিক দিন)')
                    ->options(fn (Get $get) => $this->rosterOptions($get('batch_id') ? (int) $get('batch_id') : null)),
                Toggle::make('send_absent_sms')->label('অনুপস্থিত হলে অভিভাবককে SMS পাঠান (queue)')->default(true),
            ]);
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $batch = Batch::withoutGlobalScopes()->findOrFail($data['batch_id']);
        $service = app(AttendanceService::class);
        $roster = $service->batchRoster($batch);

        if ($roster->isEmpty()) {
            Notification::make()->title('এই ব্যাচে সক্রিয় শিক্ষার্থী নেই')->warning()->send();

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
            ->title("উপস্থিতি জমা হয়েছে: মোট {$result['records']->count()} জন, অনুপস্থিত {$absentCount} জন")
            ->body(implode(' ', array_merge(
                $result['sms_queued'] ? ["অনুপস্থিতির SMS queue হয়েছে {$result['sms_queued']}টি (gateway না থাকলে log mode)।"] : [],
                $result['warnings'],
            )) ?: null)
            ->success()->send();
    }
}
