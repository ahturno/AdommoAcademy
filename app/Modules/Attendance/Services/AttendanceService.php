<?php

namespace App\Modules\Attendance\Services;

use App\Enums\AttendanceSessionStatus;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\SmsTriggerType;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Models\StudentEnrollment;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Services\SmsService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * উপস্থিতি (ERD 46–47): batch ধরে present/absent/late/leave।
 * Absent হলে guardian-কে SMS queue (log mode) — এক record-এ একবারই
 * (absent_sms_sent_at), balance না থাকলে warning, attendance আটকায় না।
 */
class AttendanceService
{
    public function __construct(private readonly SmsService $sms) {}

    /** Batch-এর সক্রিয় শিক্ষার্থী তালিকা (roll অনুযায়ী) */
    public function batchRoster(Batch $batch): Collection
    {
        return StudentEnrollment::withoutGlobalScopes()
            ->where('institute_id', $batch->institute_id)
            ->where('batch_id', $batch->id)
            ->where('status', EnrollmentStatus::Active)
            ->with('student')
            ->orderByRaw('roll_number IS NULL, roll_number')
            ->orderBy('id')
            ->get();
    }

    /**
     * একদিনের উপস্থিতি নেওয়া/সংশোধন (একই batch+date+subject-এ আবার
     * ডাকলে একই session update হয়, duplicate হয় না)।
     *
     * @param  array<int, AttendanceStatus|string>  $statusByStudentId  student_id => status
     * @param  array{subject_id?: ?int, taken_by?: ?int, notes?: ?string, send_absent_sms?: bool}  $options
     * @return array{session: AttendanceSession, records: Collection<int, AttendanceRecord>, sms_queued: int, warnings: list<string>}
     */
    public function markAttendance(Batch $batch, string $date, array $statusByStudentId, array $options = []): array
    {
        if ($statusByStudentId === []) {
            throw new DomainException('Attendance must be marked for at least one student.');
        }
        $roster = $this->batchRoster($batch);
        $rosterStudentIds = $roster->pluck('student_id')->all();
        $invalid = array_diff(array_keys($statusByStudentId), $rosterStudentIds);
        if ($invalid !== []) {
            throw new DomainException('Student IDs that are not active students of this batch were given: '.implode(', ', $invalid));
        }

        $subjectId = $options['subject_id'] ?? null;
        $session = DB::transaction(function () use ($batch, $date, $statusByStudentId, $options, $subjectId) {
            $session = AttendanceSession::withoutGlobalScopes()
                ->where('institute_id', $batch->institute_id)
                ->where('batch_id', $batch->id)
                ->whereDate('attendance_date', $date)
                ->when($subjectId, fn ($q) => $q->where('subject_id', $subjectId), fn ($q) => $q->whereNull('subject_id'))
                ->first();

            if (! $session) {
                $session = AttendanceSession::create([
                    'institute_id' => $batch->institute_id,
                    'branch_id' => $batch->branch_id,
                    'batch_id' => $batch->id,
                    'subject_id' => $subjectId,
                    'attendance_date' => $date,
                    'taken_by' => $options['taken_by'] ?? null,
                    'taken_at' => now(),
                    'source' => 'manual',
                    'status' => AttendanceSessionStatus::Submitted,
                    'notes' => $options['notes'] ?? null,
                ]);
            } else {
                $session->update([
                    'taken_by' => $options['taken_by'] ?? $session->taken_by,
                    'taken_at' => now(),
                    'status' => AttendanceSessionStatus::Submitted,
                    'notes' => $options['notes'] ?? $session->notes,
                ]);
            }

            foreach ($statusByStudentId as $studentId => $status) {
                $status = $status instanceof AttendanceStatus ? $status : AttendanceStatus::from($status);
                AttendanceRecord::withoutGlobalScopes()->updateOrCreate(
                    [
                        'institute_id' => $batch->institute_id,
                        'attendance_session_id' => $session->id,
                        'student_id' => $studentId,
                    ],
                    ['status' => $status],
                );
            }

            return $session->refresh();
        });

        $records = $session->records()->with('student')->get();
        $smsQueued = 0;
        $warnings = [];

        if ($options['send_absent_sms'] ?? true) {
            $institute = Institute::findOrFail($batch->institute_id);
            foreach ($records as $record) {
                if ($record->status !== AttendanceStatus::Absent || $record->absent_sms_sent_at !== null) {
                    continue; // একবারই SMS (ERD 47)
                }
                $result = $this->sms->queueToStudentGuardians($institute, $record->student, SmsTriggerType::Absent, [
                    'batch_name' => $batch->name,
                    'date' => Carbon::parse($date)->format('d/m/Y'),
                ], ['related_type' => 'attendance_record', 'related_id' => $record->id]);

                if ($result['queued'] > 0) {
                    $record->update(['absent_sms_sent_at' => now()]);
                    $smsQueued += $result['queued'];
                }
                $warnings = array_merge($warnings, $result['warnings']);
            }
        }

        return ['session' => $session, 'records' => $records, 'sms_queued' => $smsQueued, 'warnings' => $warnings];
    }

    /**
     * শিক্ষার্থীর উপস্থিতির সারসংক্ষেপ (student panel / report-এর জন্য)।
     *
     * @return array{total: int, present: int, absent: int, late: int, leave: int, percent: ?float}
     */
    public function studentSummary(Student $student, ?string $from = null, ?string $to = null): array
    {
        $records = AttendanceRecord::withoutGlobalScopes()
            ->where('attendance_records.institute_id', $student->institute_id)
            ->where('attendance_records.student_id', $student->id)
            ->when($from || $to, fn ($q) => $q->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
                ->when($from, fn ($q) => $q->where('attendance_sessions.attendance_date', '>=', $from))
                ->when($to, fn ($q) => $q->where('attendance_sessions.attendance_date', '<=', $to)))
            ->get(['attendance_records.status']);

        $count = fn (AttendanceStatus $s) => $records->filter(fn ($r) => $r->status === $s)->count();
        $present = $count(AttendanceStatus::Present);
        $late = $count(AttendanceStatus::Late);
        $total = $records->count() - $count(AttendanceStatus::Holiday);

        return [
            'total' => $total,
            'present' => $present,
            'absent' => $count(AttendanceStatus::Absent),
            'late' => $late,
            'leave' => $count(AttendanceStatus::Leave),
            'percent' => $total > 0 ? round(($present + $late) / $total * 100, 1) : null,
        ];
    }
}
