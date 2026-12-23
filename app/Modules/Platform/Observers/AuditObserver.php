<?php

namespace App\Modules\Platform\Observers;

use App\Enums\StudentStatus;
use App\Models\User;
use App\Modules\Admission\Models\Student;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\Notice;
use App\Modules\Platform\Models\Role;
use Illuminate\Database\Eloquent\Model;

/**
 * Security audit trail: important actions land in activity_logs under the
 * institute they belong to, so the Activity Logs page shows who did what.
 * Only field names are recorded for updates — never secret values.
 */
class AuditObserver
{
    public function created(Model $model): void
    {
        match (true) {
            $model instanceof FeePayment => ActivityLog::record(
                $model->institute_id,
                'Fee Received',
                'Tk '.number_format((float) $model->amount, 2).' from '.$this->studentLabel($model)
                    .($model->receipt_number ? ' (Receipt '.$model->receipt_number.')' : ''),
            ),
            $model instanceof Notice => ActivityLog::record(
                $model->institute_id,
                'Notice Created',
                $model->title.' (audience: '.$model->audience.', status: '.$model->status.')',
            ),
            $model instanceof User => ActivityLog::record(
                $model->institute_id,
                'User Created',
                $model->name.' ('.($model->email ?: $model->username).')',
            ),
            $model instanceof Role => ActivityLog::record(
                $model->institute_id,
                'Role Created',
                $model->name.' ('.$model->slug.')',
            ),
            $model instanceof Institute => ActivityLog::record(
                $model->id,
                'Institute Created',
                $model->name,
            ),
            default => null,
        };
    }

    public function updated(Model $model): void
    {
        match (true) {
            $model instanceof FeePayment => $this->feePaymentUpdated($model),
            $model instanceof Student => $this->studentUpdated($model),
            $model instanceof Notice => $this->noticeUpdated($model),
            $model instanceof User => $this->userUpdated($model),
            $model instanceof Role => $this->recordUpdate($model, $model->institute_id, 'Role Updated', $model->name.' ('.$model->slug.')'),
            $model instanceof Institute => $this->recordUpdate($model, $model->id, 'Institute Profile Updated', $model->name),
            default => null,
        };
    }

    public function deleted(Model $model): void
    {
        match (true) {
            $model instanceof Student => ActivityLog::record(
                $model->institute_id,
                'Student Deleted',
                $model->name_en.' ('.$model->student_code.')',
            ),
            $model instanceof User => ActivityLog::record(
                $model->institute_id,
                'User Deleted',
                $model->name.' ('.($model->email ?: $model->username).')',
            ),
            $model instanceof Role => ActivityLog::record(
                $model->institute_id,
                'Role Deleted',
                $model->name.' ('.$model->slug.')',
            ),
            $model instanceof Institute => ActivityLog::record(
                $model->id,
                'Institute Deleted',
                $model->name,
            ),
            default => null,
        };
    }

    private function feePaymentUpdated(FeePayment $payment): void
    {
        if ($payment->wasChanged('cancelled_at') && $payment->cancelled_at) {
            ActivityLog::record(
                $payment->institute_id,
                'Fee Payment Cancelled',
                'Tk '.number_format((float) $payment->amount, 2).' from '.$this->studentLabel($payment)
                    .($payment->cancellation_reason ? ' — '.$payment->cancellation_reason : ''),
            );
        }
    }

    private function studentUpdated(Student $student): void
    {
        if (! $student->wasChanged('status')) {
            return;
        }

        $status = $student->status instanceof StudentStatus ? $student->status->value : (string) $student->status;
        $action = in_array($status, ['deactivated', 'inactive'], true)
            ? 'Student Deactivated'
            : 'Student Status Changed';

        ActivityLog::record(
            $student->institute_id,
            $action,
            $student->name_en.' ('.$student->student_code.') → '.$status
                .($student->deactivation_reason ? ' — '.$student->deactivation_reason : ''),
        );
    }

    private function noticeUpdated(Notice $notice): void
    {
        if ($notice->wasChanged('status') && $notice->status === 'published') {
            ActivityLog::record($notice->institute_id, 'Notice Published', $notice->title.' (audience: '.$notice->audience.')');
        }

        if ($notice->wasChanged('sms_dispatched_at') && $notice->sms_dispatched_at) {
            ActivityLog::record(
                $notice->institute_id,
                'Notice SMS Sent',
                $notice->title.' — '.(int) $notice->sms_queued_count.' SMS queued',
            );
        }
    }

    private function userUpdated(User $user): void
    {
        $fields = $this->changedFields($user, ['updated_at', 'remember_token']);
        if ($fields === []) {
            return;
        }

        $notes = [];
        if (in_array('password', $fields, true)) {
            $notes[] = 'password changed';
        }
        if (in_array('app_authentication_secret', $fields, true)) {
            $notes[] = $user->app_authentication_secret
                ? 'two-step verification turned on'
                : 'two-step verification turned off';
        }
        if (in_array('status', $fields, true)) {
            $notes[] = 'status → '.$user->status;
        }

        ActivityLog::record(
            $user->institute_id,
            'User Updated',
            $user->name.' ('.($user->email ?: $user->username).')'
                .($notes ? ' — '.implode(', ', $notes) : ' — changed: '.implode(', ', $fields)),
        );
    }

    private function recordUpdate(Model $model, ?int $instituteId, string $action, string $label): void
    {
        $fields = $this->changedFields($model, ['updated_at']);
        if ($fields === []) {
            return;
        }

        ActivityLog::record($instituteId, $action, $label.' — changed: '.implode(', ', $fields));
    }

    /** @return list<string> */
    private function changedFields(Model $model, array $exclude): array
    {
        return array_values(array_diff(array_keys($model->getChanges()), $exclude));
    }

    private function studentLabel(FeePayment $payment): string
    {
        $student = Student::withoutGlobalScopes()->find($payment->student_id);

        return $student ? $student->name_en.' ('.$student->student_code.')' : 'student #'.$payment->student_id;
    }
}
