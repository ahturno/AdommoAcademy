<?php

namespace App\Modules\Platform\Services;

use App\Enums\SmsTriggerType;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Branch;
use App\Modules\Hr\Models\Staff;
use App\Modules\Hr\Models\Teacher;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\Notice;
use App\Modules\Sms\Services\SmsService;

/**
 * Notice publish → SMS dispatch (log mode until a real gateway is on).
 *
 * A published notice with send_sms queues one SMS per audience phone via
 * SmsService::sendBulk (wallet ledger + queued messages, same as Bulk SMS).
 * sms_dispatched_at is stamped after a successful queue so editing the
 * notice never re-sends. If the wallet cannot cover even one message,
 * nothing is stamped and the notice can be dispatched again later.
 */
class NoticeService
{
    public function __construct(private readonly SmsService $sms) {}

    /**
     * @return array{dispatched: bool, queued: int, skipped: int, warnings: list<string>}
     */
    public function dispatchSms(Notice $notice): array
    {
        $notice = Notice::withoutGlobalScopes()->findOrFail($notice->id);

        if (! $notice->send_sms || $notice->status !== 'published' || $notice->sms_dispatched_at) {
            return ['dispatched' => false, 'queued' => 0, 'skipped' => 0, 'warnings' => []];
        }

        $institute = Institute::withoutGlobalScopes()->findOrFail($notice->institute_id);
        $recipients = $this->recipients($notice, $institute);

        if ($recipients === []) {
            $notice->update(['sms_dispatched_at' => now(), 'sms_queued_count' => 0]);

            return ['dispatched' => true, 'queued' => 0, 'skipped' => 0,
                'warnings' => ['No phone numbers found for this notice audience — no SMS queued.']];
        }

        $body = trim($notice->title."\n".$notice->body);
        $result = $this->sms->sendBulk($institute, $recipients, $body, [
            'title' => 'Notice: '.$notice->title,
            'audience_type' => 'notice_'.$notice->audience,
            'audience_filter' => ['notice_id' => $notice->id, 'branch_id' => $notice->branch_id, 'batch_id' => $notice->batch_id],
            'trigger' => SmsTriggerType::Notice,
            'created_by' => $notice->created_by,
            'related_type' => Notice::class,
            'related_id' => $notice->id,
        ]);

        if ($result['queued'] > 0) {
            $notice->update([
                'sms_dispatched_at' => now(),
                'sms_queued_count' => $result['queued'],
            ]);
        }

        return [
            'dispatched' => $result['queued'] > 0,
            'queued' => $result['queued'],
            'skipped' => $result['skipped'],
            'warnings' => $result['warnings'],
        ];
    }

    /** @return list<array{phone: string, name: ?string, student_id: ?int, guardian_id: ?int, placeholders: array<string, string>}> */
    private function recipients(Notice $notice, Institute $institute): array
    {
        switch ($notice->audience) {
            case 'teachers':
                return Teacher::withoutGlobalScopes()
                    ->where('institute_id', $institute->id)
                    ->when($notice->branch_id, fn ($q) => $q->where('branch_id', $notice->branch_id))
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->get()
                    ->map(fn (Teacher $t) => $this->person($t->phone, $t->name))
                    ->all();
            case 'staff':
                return Staff::withoutGlobalScopes()
                    ->where('institute_id', $institute->id)
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->get()
                    ->map(fn (Staff $s) => $this->person($s->phone, $s->name))
                    ->all();
            case 'batch':
                $batch = $notice->batch_id
                    ? Batch::withoutGlobalScopes()->where('institute_id', $institute->id)->find($notice->batch_id)
                    : null;

                return $batch ? $this->sms->guardianRecipientsForBatch($batch) : [];
            default: // all, students, guardians → guardians of active students
                if ($notice->branch_id) {
                    $branch = Branch::withoutGlobalScopes()
                        ->where('institute_id', $institute->id)->find($notice->branch_id);
                    if ($branch) {
                        return $this->sms->guardianRecipientsForBranch($institute, $branch);
                    }
                }

                return $this->sms->guardianRecipientsForInstitute($institute);
        }
    }

    /** @return array{phone: string, name: ?string, student_id: null, guardian_id: null, placeholders: array<string, string>} */
    private function person(string $phone, ?string $name): array
    {
        return ['phone' => $phone, 'name' => $name, 'student_id' => null, 'guardian_id' => null, 'placeholders' => []];
    }
}
