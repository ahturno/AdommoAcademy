<?php

namespace App\Modules\Admission\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Models\Guardian;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Models\StudentEnrollment;
use App\Modules\Platform\Models\Institute;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Admission workflow (ERD 11.1-এর core অংশ): এক transaction-এ
 * student (auto student code) + primary guardian + batch enrollment।
 * Fee invoice / welcome SMS / student login user — সংশ্লিষ্ট module এলে
 * এখানেই যোগ হবে।
 *
 * Capacity soft limit (ERD D8): batch পূর্ণ হলে block নয় —
 * warning ফেরত আসে, enrollment waitlisted হয় (waitlist চালু থাকলে),
 * অথবা force_over_capacity দিলে allow_over_capacity থাকা সাপেক্ষে
 * সরাসরি active হয়।
 */
class AdmissionService
{
    /**
     * @param  array<string, mixed>  $studentData  name_en আবশ্যক; বাকি students column
     * @param  array<string, mixed>|null  $guardianData  name + phone দিলে primary guardian যুক্ত হবে
     * @param  array{code_prefix?: string, force_over_capacity?: bool, monthly_fee_amount?: float|null, discount_percent?: float, enrolled_on?: string}  $options
     * @return array{student: Student, enrollment: StudentEnrollment, guardian: ?Guardian, warnings: list<string>}
     */
    public function admit(Institute $institute, Batch $batch, array $studentData, ?array $guardianData = null, array $options = []): array
    {
        if ($batch->institute_id !== $institute->id) {
            throw new DomainException('This batch does not belong to this institute.');
        }

        return DB::transaction(function () use ($institute, $batch, $studentData, $guardianData, $options) {
            $warnings = [];

            // Duplicate সতর্কতা (hard block নয় — ভাইবোন একই phone ব্যবহার করতে পারে, ERD 33)
            $phone = $studentData['phone'] ?? ($guardianData['phone'] ?? null);
            if ($phone && Student::withoutGlobalScopes()
                ->where('institute_id', $institute->id)
                ->where(fn ($q) => $q->where('phone', $phone)->orWhere('whatsapp_phone', $phone))
                ->where('name_en', $studentData['name_en'] ?? '')
                ->exists()) {
                $warnings[] = 'A student with the same name and phone already exists — please check for duplicates.';
            }

            $student = Student::create(array_merge($studentData, [
                'institute_id' => $institute->id,
                'branch_id' => $studentData['branch_id'] ?? $batch->branch_id,
                'student_code' => $studentData['student_code']
                    ?? $this->generateStudentCode($institute, $options['code_prefix'] ?? 'STU'),
                'admission_date' => $studentData['admission_date'] ?? now()->toDateString(),
                'status' => StudentStatus::Active,
            ]));

            $guardian = null;
            if (! empty($guardianData['name']) && ! empty($guardianData['phone'])) {
                // একই guardian-এর একাধিক সন্তান: phone মিললে পুরনো guardian-ই ব্যবহার হবে
                $guardian = Guardian::withoutGlobalScopes()->firstOrCreate(
                    ['institute_id' => $institute->id, 'phone' => $guardianData['phone']],
                    array_merge($guardianData, ['institute_id' => $institute->id]),
                );
                // Returning guardian: fill any still-blank profile fields
                // (relation/occupation/whatsapp/email/nid/address) from this
                // admission without overwriting data already on record.
                $blankFills = collect($guardianData)
                    ->only(['name', 'relation', 'whatsapp_phone', 'email', 'occupation', 'address', 'nid_number'])
                    ->filter(fn ($value, $key) => $value !== null && $value !== '' && blank($guardian->{$key}))
                    ->all();
                if ($blankFills) {
                    $guardian->update($blankFills);
                }
                $student->guardians()->attach($guardian->id, [
                    'institute_id' => $institute->id,
                    'relation' => $guardianData['relation'] ?? 'guardian',
                    'is_primary' => true,
                    'is_emergency_contact' => true,
                    'receives_sms' => true,
                ]);
            }

            [$status, $capacityWarning] = $this->resolveEnrollmentStatus($batch, (bool) ($options['force_over_capacity'] ?? false));
            if ($capacityWarning) {
                $warnings[] = $capacityWarning;
            }

            $enrollment = StudentEnrollment::create([
                'institute_id' => $institute->id,
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'academic_session_id' => $batch->academic_session_id,
                'status' => $status,
                'enrolled_on' => $options['enrolled_on'] ?? now()->toDateString(),
                'monthly_fee_amount' => $options['monthly_fee_amount'] ?? null,
                'discount_percent' => $options['discount_percent'] ?? 0,
            ]);

            return compact('student', 'enrollment', 'guardian', 'warnings');
        });
    }

    /**
     * আগে থেকে থাকা student-কে আরেক batch-এ ভর্তি (subject-wise batch)।
     * একই batch-এ দুটি active/waitlisted enrollment হবে না (ERD 36)।
     *
     * @return array{enrollment: StudentEnrollment, warnings: list<string>}
     */
    public function enroll(Student $student, Batch $batch, array $options = []): array
    {
        if ($student->institute_id !== $batch->institute_id) {
            throw new DomainException('The student and batch belong to different institutes.');
        }

        $exists = StudentEnrollment::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->where('batch_id', $batch->id)
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Waitlisted])
            ->exists();
        if ($exists) {
            throw new DomainException('This student is already active/waitlisted in this batch.');
        }

        [$status, $warning] = $this->resolveEnrollmentStatus($batch, (bool) ($options['force_over_capacity'] ?? false));

        $enrollment = StudentEnrollment::create([
            'institute_id' => $batch->institute_id,
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'academic_session_id' => $batch->academic_session_id,
            'status' => $status,
            'enrolled_on' => $options['enrolled_on'] ?? now()->toDateString(),
            'monthly_fee_amount' => $options['monthly_fee_amount'] ?? null,
            'discount_percent' => $options['discount_percent'] ?? 0,
        ]);

        return ['enrollment' => $enrollment, 'warnings' => array_filter([$warning])];
    }

    /**
     * Skip করা student deactivate (ERD D9/11.7): enrollment ও student
     * deactivated হবে, কিন্তু পুরনো history (enrollment record) থেকে যাবে।
     */
    public function deactivate(Student $student, ?string $reason = null): Student
    {
        return DB::transaction(function () use ($student, $reason) {
            $student->enrollments()
                ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Waitlisted])
                ->update([
                    'status' => EnrollmentStatus::Deactivated,
                    'left_on' => now()->toDateString(),
                    'transfer_reason' => $reason,
                ]);

            $student->update([
                'status' => StudentStatus::Deactivated,
                'deactivated_at' => now(),
                'deactivation_reason' => $reason,
            ]);

            return $student->refresh();
        });
    }


    /** Batch Transfer: current active enrollment transferred, new batch enrollment created, history kept. */
    public function transferBatch(Student $student, Batch $newBatch, ?string $reason = null): array
    {
        if ($student->institute_id !== $newBatch->institute_id) {
            throw new DomainException('The student and batch belong to different institutes.');
        }
        return DB::transaction(function () use ($student, $newBatch, $reason) {
            $current = StudentEnrollment::withoutGlobalScopes()
                ->where('student_id', $student->id)
                ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Waitlisted])
                ->latest('id')->first();
            if ($current && $current->batch_id === $newBatch->id) {
                throw new DomainException('This student is already in this batch.');
            }
            $current?->update(['status' => EnrollmentStatus::Transferred, 'left_on' => now()->toDateString(), 'transfer_reason' => $reason]);
            [$status, $warning] = $this->resolveEnrollmentStatus($newBatch, false);
            $enrollment = StudentEnrollment::create([
                'institute_id' => $newBatch->institute_id, 'student_id' => $student->id,
                'batch_id' => $newBatch->id, 'academic_session_id' => $newBatch->academic_session_id,
                'status' => $status, 'enrolled_on' => now()->toDateString(),
                'monthly_fee_amount' => $current?->monthly_fee_amount,
                'discount_percent' => $current?->discount_percent ?? 0,
                'transfer_reason' => $reason, 'previous_enrollment_id' => $current?->id,
            ]);
            $student->update(['branch_id' => $newBatch->branch_id, 'status' => StudentStatus::Active]);
            return ['enrollment' => $enrollment, 'previous' => $current, 'warnings' => array_filter([$warning])];
        });
    }

    /** Class Promotion: bulk move active students of a batch to a new batch/session. */
    public function promoteBatch(Batch $from, Batch $to): array
    {
        if ($from->institute_id !== $to->institute_id) {
            throw new DomainException('Both batches must belong to the same institute.');
        }
        $moved = 0; $skipped = 0;
        $enrollments = StudentEnrollment::withoutGlobalScopes()
            ->where('batch_id', $from->id)->where('status', EnrollmentStatus::Active)->with('student')->get();
        foreach ($enrollments as $enrollment) {
            if (! $enrollment->student) { $skipped++; continue; }
            $this->transferBatch($enrollment->student, $to, 'Class promotion');
            $moved++;
        }
        return ['moved' => $moved, 'skipped' => $skipped];
    }

    /** Reactivate: student আবার active; batch-এ ফেরত যেতে enroll() আলাদা করে ডাকতে হবে। */
    public function reactivate(Student $student): Student
    {
        $student->update([
            'status' => StudentStatus::Active,
            'deactivated_at' => null,
            'deactivation_reason' => null,
        ]);

        return $student->refresh();
    }

    /** জায়গা খালি হলে waitlist-এর প্রথমজনকে active করা। */
    public function promoteFromWaitlist(Batch $batch): ?StudentEnrollment
    {
        if ($batch->isFull()) {
            return null;
        }

        $next = $batch->waitlistedEnrollments()->first();
        $next?->update(['status' => EnrollmentStatus::Active]);

        return $next;
    }

    /** @return array{0: EnrollmentStatus, 1: ?string} */
    private function resolveEnrollmentStatus(Batch $batch, bool $forceOverCapacity): array
    {
        if (! $batch->isFull()) {
            return [EnrollmentStatus::Active, null];
        }

        $warning = "Batch \"{$batch->name}\" is full ({$batch->activeStudentCount()}/{$batch->capacity}).";

        if ($forceOverCapacity && $batch->allow_over_capacity) {
            return [EnrollmentStatus::Active, $warning.' Admitted over capacity (soft limit).'];
        }

        if ($batch->waitlist_enabled) {
            return [EnrollmentStatus::Waitlisted, $warning.' Student placed on the waitlist.'];
        }

        if ($batch->allow_over_capacity) {
            return [EnrollmentStatus::Active, $warning.' Admitted over capacity (soft limit).'];
        }

        throw new DomainException($warning.' Neither over-capacity admission nor waitlist is enabled for this batch.');
    }

    /** যেমন STU-2026-0001 — institute অনুযায়ী ক্রমিক, মুছে ফেলা code-ও আবার ব্যবহার হবে না */
    private function generateStudentCode(Institute $institute, string $prefix): string
    {
        $year = now()->year;
        $sequence = Student::withoutGlobalScopes()->withTrashed()
            ->where('institute_id', $institute->id)->count() + 1;

        do {
            $code = sprintf('%s-%d-%04d', strtoupper($prefix), $year, $sequence++);
        } while (Student::withoutGlobalScopes()->withTrashed()
            ->where('institute_id', $institute->id)
            ->where('student_code', $code)->exists());

        return $code;
    }
}
