<?php

namespace App\Modules\Sms\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\SmsCampaignStatus;
use App\Enums\SmsMessageStatus;
use App\Enums\SmsTriggerType;
use App\Enums\SmsWalletStatus;
use App\Enums\SmsWalletTransactionStatus;
use App\Enums\SmsWalletTransactionType;
use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Branch;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Models\StudentEnrollment;
use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Contracts\SmsGatewayInterface;
use App\Modules\Sms\Exceptions\InsufficientSmsBalanceException;
use App\Modules\Sms\Gateways\LogSmsGateway;
use App\Modules\Sms\Models\SmsCampaign;
use App\Modules\Sms\Models\SmsMessage;
use App\Modules\Sms\Models\SmsTemplate;
use App\Modules\Sms\Models\SmsWallet;
use App\Modules\Sms\Models\SmsWalletTransaction;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * SMS wallet + ledger + queue/log (ERD D10, 99–103)।
 *
 * নিয়ম:
 * - Balance সরাসরি বদল নয়: প্রতিটা যোগ/বিয়োগ sms_wallet_transactions ledger-এ।
 * - Balance add প্রথমে pending, manual approval-এ completed + balance যোগ।
 * - SMS queue করার সময়ই credit কাটে (usage ledger) — overdraw আটকাতে;
 *   gateway-তে fail হলে refund ledger দিয়ে ফেরত।
 * - Gateway না থাকলে message 'queued' থাকে (log mode), আসল SMS যায় না।
 * - Balance না থাকলে queue হবে না (InsufficientSmsBalanceException)।
 */
class SmsService
{
    /** বাংলা default template (ERD 99) — institute পরে নিজে বদলাতে পারবে */
    public const DEFAULT_TEMPLATES = [
        'absent' => ['Absent SMS', 'আসসালামু আলাইকুম। {{student_name}} আজ {{date}} তারিখে {{institute_name}}-এর {{batch_name}} ব্যাচের ক্লাসে অনুপস্থিত ছিল। অনুগ্রহ করে খোঁজ নিন।'],
        'result' => ['Result SMS', 'আসসালামু আলাইকুম। {{student_name}}-এর {{exam_name}} পরীক্ষার ফলাফল: {{result}}। — {{institute_name}}'],
        'fee_due' => ['Fee Due SMS', 'আসসালামু আলাইকুম। {{student_name}}-এর {{billing_month}} মাসের ফি বকেয়া {{due_amount}} টাকা। পরিশোধের শেষ তারিখ {{due_date}}। — {{institute_name}}'],
        'fee_receipt' => ['Fee Receipt SMS', 'আসসালামু আলাইকুম। {{student_name}}-এর ফি বাবদ {{amount}} টাকা পাওয়া গেছে। রসিদ নং {{receipt_number}}, বর্তমান বকেয়া {{due_amount}} টাকা। ধন্যবাদ। — {{institute_name}}'],
        'welcome' => ['Welcome SMS', 'আসসালামু আলাইকুম। {{institute_name}}-এ {{student_name}}-কে স্বাগতম! ব্যাচ: {{batch_name}}। যেকোনো প্রয়োজনে যোগাযোগ করুন।'],
    ];

    public function ensureWallet(Institute $institute): SmsWallet
    {
        return SmsWallet::withoutGlobalScopes()->firstOrCreate(
            ['institute_id' => $institute->id],
            ['balance_credits' => 0, 'status' => SmsWalletStatus::Active],
        );
    }

    /** Default বাংলা template seed — idempotent, institute-এর বদলানো template ছোঁবে না */
    public function ensureDefaultTemplates(Institute $institute): void
    {
        foreach (self::DEFAULT_TEMPLATES as $trigger => [$name, $body]) {
            $template = SmsTemplate::withoutGlobalScopes()->firstOrCreate(
                ['institute_id' => $institute->id, 'trigger_type' => $trigger, 'language' => 'bn', 'is_system' => true],
                ['name' => $name, 'body' => $body, 'is_active' => true],
            );
            if ($template->name !== $name) {
                $template->update(['name' => $name]);
            }
        }
    }

    public function ensureDefaults(Institute $institute): SmsWallet
    {
        $this->ensureDefaultTemplates($institute);

        return $this->ensureWallet($institute);
    }

    // ---------------------------------------------------------------- wallet

    /**
     * Balance add-এর অনুরোধ (website/manual): pending ledger row,
     * balance তখনই বাড়ে না — approval লাগবে (ERD 101)।
     */
    public function requestBalanceAdd(Institute $institute, int $credits, ?float $amountPaid = null, ?PaymentMethod $method = null, ?string $reference = null, ?string $notes = null): SmsWalletTransaction
    {
        if ($credits <= 0) {
            throw new DomainException('SMS credit must be positive.');
        }
        $wallet = $this->ensureWallet($institute);

        return SmsWalletTransaction::create([
            'institute_id' => $institute->id,
            'sms_wallet_id' => $wallet->id,
            'type' => SmsWalletTransactionType::Purchase,
            'credits' => $credits,
            'balance_after' => $wallet->balance_credits, // pending: এখনো যোগ হয়নি
            'amount_paid' => $amountPaid,
            'payment_method' => $method,
            'transaction_reference' => $reference,
            'status' => SmsWalletTransactionStatus::Pending,
            'notes' => $notes,
        ]);
    }

    /** Pending balance-add অনুমোদন: একই transaction-এ ledger completed + wallet balance যোগ */
    public function approveBalanceAdd(SmsWalletTransaction $transaction, ?User $approver = null): SmsWalletTransaction
    {
        return DB::transaction(function () use ($transaction, $approver) {
            $transaction = SmsWalletTransaction::withoutGlobalScopes()->lockForUpdate()->findOrFail($transaction->id);
            if ($transaction->status !== SmsWalletTransactionStatus::Pending) {
                throw new DomainException('Only a pending balance-add can be approved.');
            }
            $wallet = SmsWallet::withoutGlobalScopes()->lockForUpdate()->findOrFail($transaction->sms_wallet_id);

            $wallet->balance_credits += $transaction->credits;
            $wallet->total_purchased_credits += max($transaction->credits, 0);
            $wallet->save();

            $transaction->update([
                'status' => SmsWalletTransactionStatus::Completed,
                'balance_after' => $wallet->balance_credits,
                'approved_by' => $approver?->id,
            ]);

            return $transaction->refresh();
        });
    }

    public function rejectBalanceAdd(SmsWalletTransaction $transaction, ?User $approver = null, ?string $reason = null): SmsWalletTransaction
    {
        if ($transaction->status !== SmsWalletTransactionStatus::Pending) {
            throw new DomainException('Only a pending balance-add can be rejected.');
        }
        $transaction->update([
            'status' => SmsWalletTransactionStatus::Failed,
            'approved_by' => $approver?->id,
            'notes' => trim(($transaction->notes ?? '').' '.($reason ?? '')) ?: null,
        ]);

        return $transaction->refresh();
    }

    /** সরাসরি সমন্বয় (bonus/adjustment) — completed ledger rowসহ */
    public function adjustCredits(Institute $institute, int $credits, SmsWalletTransactionType $type = SmsWalletTransactionType::Adjustment, ?string $notes = null): SmsWalletTransaction
    {
        if ($credits === 0) {
            throw new DomainException('Adjustment credit cannot be zero.');
        }
        $this->ensureWallet($institute);

        return DB::transaction(function () use ($institute, $credits, $type, $notes) {
            $wallet = SmsWallet::withoutGlobalScopes()->where('institute_id', $institute->id)->lockForUpdate()->firstOrFail();
            if ($wallet->balance_credits + $credits < 0) {
                throw new InsufficientSmsBalanceException(-$credits, $wallet->balance_credits);
            }
            $wallet->balance_credits += $credits;
            if ($type === SmsWalletTransactionType::Purchase || $type === SmsWalletTransactionType::Bonus) {
                $wallet->total_purchased_credits += max($credits, 0);
            }
            $wallet->save();

            return SmsWalletTransaction::create([
                'institute_id' => $institute->id,
                'sms_wallet_id' => $wallet->id,
                'type' => $type,
                'credits' => $credits,
                'balance_after' => $wallet->balance_credits,
                'status' => SmsWalletTransactionStatus::Completed,
                'notes' => $notes,
            ]);
        });
    }

    // ----------------------------------------------------------------- queue

    /** Bangla Unicode: 70 অক্ষরে 1 segment, এরপর প্রতি 67-তে 1; ASCII: 160/153 */
    public static function segmentCount(string $body): int
    {
        $length = mb_strlen($body);
        $unicode = (bool) preg_match('/[^\x00-\x7F]/u', $body);
        [$single, $multi] = $unicode ? [70, 67] : [160, 153];

        return $length <= $single ? 1 : (int) ceil($length / $multi);
    }

    /**
     * Cost estimate for the compose screen — same segment maths as the
     * actual credit charge, so the estimate matches what will be deducted.
     *
     * @return array{characters: int, unicode: bool, chars_per_part: int,
     *               parts_per_recipient: int, recipients: int, total_credits: int}
     */
    public static function estimateCredits(string $body, int $recipients = 1): array
    {
        $unicode = (bool) preg_match('/[^\x00-\x7F]/u', $body);
        $parts = trim($body) === '' ? 0 : self::segmentCount($body);
        $recipients = max(0, $recipients);

        return [
            'characters' => mb_strlen($body),
            'unicode' => $unicode,
            'chars_per_part' => $unicode ? 70 : 160,
            'parts_per_recipient' => $parts,
            'recipients' => $recipients,
            'total_credits' => $parts * $recipients,
        ];
    }

    public static function renderBody(string $body, array $placeholders): string
    {
        foreach ($placeholders as $key => $value) {
            $body = str_replace('{{'.$key.'}}', (string) $value, $body);
        }

        return preg_replace('/\{\{[a-z_]+\}\}/', '', $body);
    }

    /**
     * একটা SMS queue করা: credit কেটে usage ledger + queued message।
     * Balance কম হলে InsufficientSmsBalanceException — queue হবে না।
     *
     * @param  array{recipient_name?: ?string, recipient_type?: string, student_id?: ?int, guardian_id?: ?int, sms_campaign_id?: ?int, sms_template_id?: ?int, related_type?: ?string, related_id?: ?int}  $options
     */
    public function queueMessage(Institute $institute, string $phone, string $body, SmsTriggerType $trigger = SmsTriggerType::Manual, array $options = []): SmsMessage
    {
        $phone = trim($phone);
        if ($phone === '' || trim($body) === '') {
            throw new DomainException('Both phone and message are required for SMS.');
        }
        $this->ensureWallet($institute);
        $segments = self::segmentCount($body);

        return DB::transaction(function () use ($institute, $phone, $body, $trigger, $options, $segments) {
            $wallet = SmsWallet::withoutGlobalScopes()->where('institute_id', $institute->id)->lockForUpdate()->firstOrFail();
            if ($wallet->status !== SmsWalletStatus::Active) {
                throw new DomainException('SMS wallet is suspended — SMS cannot be queued.');
            }
            if ($wallet->balance_credits < $segments) {
                throw new InsufficientSmsBalanceException($segments, $wallet->balance_credits);
            }

            $message = SmsMessage::create([
                'institute_id' => $institute->id,
                'sms_campaign_id' => $options['sms_campaign_id'] ?? null,
                'sms_template_id' => $options['sms_template_id'] ?? null,
                'trigger_type' => $trigger,
                'recipient_name' => $options['recipient_name'] ?? null,
                'recipient_phone' => $phone,
                'recipient_type' => $options['recipient_type'] ?? 'guardian',
                'student_id' => $options['student_id'] ?? null,
                'guardian_id' => $options['guardian_id'] ?? null,
                'message_body' => $body,
                'character_count' => mb_strlen($body),
                'segment_count' => $segments,
                'credits_charged' => $segments,
                'status' => SmsMessageStatus::Queued,
                'queued_at' => now(),
                'related_type' => $options['related_type'] ?? null,
                'related_id' => $options['related_id'] ?? null,
            ]);

            $wallet->balance_credits -= $segments;
            $wallet->total_used_credits += $segments;
            $wallet->save();

            SmsWalletTransaction::create([
                'institute_id' => $institute->id,
                'sms_wallet_id' => $wallet->id,
                'type' => SmsWalletTransactionType::Usage,
                'credits' => -$segments,
                'balance_after' => $wallet->balance_credits,
                'status' => SmsWalletTransactionStatus::Completed,
                'related_sms_message_id' => $message->id,
            ]);

            return $message;
        });
    }

    /** Trigger-এর template দিয়ে SMS queue; template না থাকলে default বাংলা লেখা */
    public function queueTemplateMessage(Institute $institute, SmsTriggerType $trigger, string $phone, array $placeholders, array $options = []): SmsMessage
    {
        $this->ensureDefaultTemplates($institute);
        $template = SmsTemplate::withoutGlobalScopes()
            ->where('institute_id', $institute->id)
            ->where('trigger_type', $trigger->value)
            ->where('is_active', true)
            ->orderByDesc('is_system')
            ->first();

        $body = $template
            ? $template->render($placeholders)
            : self::renderBody(self::DEFAULT_TEMPLATES[$trigger->value][1] ?? '{{student_name}}', $placeholders);

        return $this->queueMessage($institute, $phone, $body, $trigger, array_merge($options, [
            'sms_template_id' => $template?->id,
        ]));
    }

    /**
     * শিক্ষার্থীর guardian-দের (receives_sms) কাছে template SMS; guardian না
     * থাকলে শিক্ষার্থীর নিজের phone। একটাও queue না হলে exception ছুঁড়বে না —
     * ['queued' => n, 'warnings' => [...]] ফেরত দেবে, যাতে fee/attendance আটকে না যায়।
     *
     * @return array{queued: int, warnings: list<string>}
     */
    public function queueToStudentGuardians(Institute $institute, Student $student, SmsTriggerType $trigger, array $placeholders, array $options = []): array
    {
        $placeholders = array_merge([
            'student_name' => $student->name_bn ?: $student->name_en,
            'institute_name' => $institute->legal_name ?: $institute->name,
        ], $placeholders);

        $guardians = $student->guardians()->wherePivot('receives_sms', true)->get();
        $targets = $guardians->map(fn ($g) => [
            'phone' => $g->phone, 'name' => $g->name, 'guardian_id' => $g->id, 'type' => 'guardian',
        ])->all();
        if ($targets === [] && $student->phone) {
            $targets[] = ['phone' => $student->phone, 'name' => $student->name_en, 'guardian_id' => null, 'type' => 'student'];
        }
        if ($targets === []) {
            return ['queued' => 0, 'warnings' => ["{$student->name_en} has no guardian/student phone — SMS was not queued."]];
        }

        $queued = 0;
        $warnings = [];
        foreach ($targets as $target) {
            try {
                $this->queueTemplateMessage($institute, $trigger, $target['phone'], array_merge($placeholders, [
                    'guardian_name' => $target['name'],
                ]), array_merge($options, [
                    'recipient_name' => $target['name'],
                    'recipient_type' => $target['type'],
                    'student_id' => $student->id,
                    'guardian_id' => $target['guardian_id'],
                ]));
                $queued++;
            } catch (InsufficientSmsBalanceException $e) {
                $warnings[] = $e->getMessage();
                break;
            }
        }

        return ['queued' => $queued, 'warnings' => $warnings];
    }

    // ------------------------------------------------------------------ bulk

    /**
     * Batch-এর সক্রিয় শিক্ষার্থীদের guardian তালিকা (bulk SMS-এর জন্য)।
     *
     * @return list<array{phone: string, name: ?string, student_id: int, guardian_id: ?int, placeholders: array<string, string>}>
     */
    public function guardianRecipientsForBatch(Batch $batch): array
    {
        $enrollments = StudentEnrollment::withoutGlobalScopes()
            ->where('institute_id', $batch->institute_id)
            ->where('batch_id', $batch->id)
            ->where('status', EnrollmentStatus::Active)
            ->with('student.guardians')
            ->get();

        return $this->recipientsFromEnrollments($enrollments, ['batch_name' => $batch->name]);
    }

    /** @return list<array{phone: string, name: ?string, student_id: int, guardian_id: ?int, placeholders: array<string, string>}> */
    public function guardianRecipientsForClass(Institute $institute, AcademicClass $class): array
    {
        $enrollments = StudentEnrollment::withoutGlobalScopes()
            ->where('student_enrollments.institute_id', $institute->id)
            ->where('student_enrollments.status', EnrollmentStatus::Active)
            ->whereHas('batch', fn ($q) => $q->withoutGlobalScopes()->where('academic_class_id', $class->id))
            ->with(['student.guardians', 'batch'])
            ->get();

        return $this->recipientsFromEnrollments($enrollments, ['class_name' => $class->name_bn ?: $class->name]);
    }

    /** Guardians of every active student in the institute (bulk SMS "all"). */
    public function guardianRecipientsForInstitute(Institute $institute): array
    {
        $enrollments = StudentEnrollment::withoutGlobalScopes()
            ->where('student_enrollments.institute_id', $institute->id)
            ->where('student_enrollments.status', EnrollmentStatus::Active)
            ->with(['student.guardians', 'batch'])
            ->get();

        return $this->recipientsFromEnrollments($enrollments, []);
    }

    /** Guardians of active students in one branch (notice audience filter). */
    public function guardianRecipientsForBranch(Institute $institute, Branch $branch): array
    {
        $enrollments = StudentEnrollment::withoutGlobalScopes()
            ->where('student_enrollments.institute_id', $institute->id)
            ->where('student_enrollments.status', EnrollmentStatus::Active)
            ->whereHas('batch', fn ($q) => $q->withoutGlobalScopes()->where('branch_id', $branch->id))
            ->with(['student.guardians', 'batch'])
            ->get();

        return $this->recipientsFromEnrollments($enrollments, []);
    }

    private function recipientsFromEnrollments($enrollments, array $extraPlaceholders): array
    {
        $recipients = [];
        foreach ($enrollments as $enrollment) {
            $student = $enrollment->student;
            if (! $student) {
                continue;
            }
            $placeholders = array_merge($extraPlaceholders, [
                'student_name' => $student->name_bn ?: $student->name_en,
                'batch_name' => $extraPlaceholders['batch_name'] ?? ($enrollment->batch?->name ?? ''),
            ]);
            $guardians = $student->guardians->filter(fn ($g) => (bool) $g->pivot->receives_sms);
            if ($guardians->isEmpty()) {
                if ($student->phone) {
                    $recipients[] = ['phone' => $student->phone, 'name' => $student->name_en, 'student_id' => $student->id, 'guardian_id' => null, 'placeholders' => $placeholders];
                }

                continue;
            }
            foreach ($guardians as $guardian) {
                $recipients[] = [
                    'phone' => $guardian->phone, 'name' => $guardian->name,
                    'student_id' => $student->id, 'guardian_id' => $guardian->id,
                    'placeholders' => array_merge($placeholders, ['guardian_name' => $guardian->name]),
                ];
            }
        }

        return $recipients;
    }

    /**
     * Bulk SMS: campaign + প্রতি recipient-এর queued message (log mode-এ
     * আসল SMS যায় না)। একই phone+একই লেখা duplicate বাদ। Balance শেষ
     * হলে বাকিগুলো skipped হিসেবে গোনা হয়, পুরোটা fail করে না।
     *
     * @param  list<array{phone: string, name?: ?string, student_id?: ?int, guardian_id?: ?int, placeholders?: array<string, string>}>  $recipients
     * @param  array{title?: ?string, audience_type?: string, audience_filter?: ?array, trigger?: SmsTriggerType, sms_template_id?: ?int, created_by?: ?int}  $options
     * @return array{campaign: SmsCampaign, queued: int, skipped: int, credits_used: int, warnings: list<string>}
     */
    public function sendBulk(Institute $institute, array $recipients, string $body, array $options = []): array
    {
        $campaign = SmsCampaign::create([
            'institute_id' => $institute->id,
            'title' => $options['title'] ?? null,
            'message_body' => $body,
            'audience_type' => $options['audience_type'] ?? 'batch',
            'audience_filter' => $options['audience_filter'] ?? null,
            'status' => SmsCampaignStatus::Queued,
            'created_by' => $options['created_by'] ?? null,
        ]);

        $queued = $skipped = $creditsUsed = 0;
        $warnings = [];
        $seen = [];
        foreach ($recipients as $recipient) {
            $rendered = self::renderBody($body, array_merge(
                ['institute_name' => $institute->legal_name ?: $institute->name],
                $recipient['placeholders'] ?? [],
            ));
            $key = $recipient['phone'].'|'.$rendered;
            if (isset($seen[$key])) {
                $skipped++;

                continue;
            }
            $seen[$key] = true;

            try {
                $message = $this->queueMessage($institute, $recipient['phone'], $rendered, $options['trigger'] ?? SmsTriggerType::Manual, [
                    'recipient_name' => $recipient['name'] ?? null,
                    'student_id' => $recipient['student_id'] ?? null,
                    'guardian_id' => $recipient['guardian_id'] ?? null,
                    'sms_campaign_id' => $campaign->id,
                    'sms_template_id' => $options['sms_template_id'] ?? null,
                    'related_type' => $options['related_type'] ?? null,
                    'related_id' => $options['related_id'] ?? null,
                ]);
                $queued++;
                $creditsUsed += $message->credits_charged;
            } catch (InsufficientSmsBalanceException $e) {
                $warnings[] = $e->getMessage();
                $skipped += count($recipients) - $queued - $skipped;
                break;
            }
        }

        $campaign->update([
            'total_recipients' => $queued,
            'total_credits_used' => $creditsUsed,
            'status' => $queued > 0 ? SmsCampaignStatus::Queued : SmsCampaignStatus::Failed,
        ]);

        // Audit trail: bulk/notice SMS sends are visible in Activity Logs.
        ActivityLog::record(
            $institute->id,
            'SMS Sent',
            ($options['title'] ?? 'Bulk SMS').' — '.$queued.' SMS queued, '.$creditsUsed.' credit(s) used',
        );

        return ['campaign' => $campaign->refresh(), 'queued' => $queued, 'skipped' => $skipped, 'credits_used' => $creditsUsed, 'warnings' => $warnings];
    }

    // --------------------------------------------------------------- gateway

    /**
     * Queued SMS gateway দিয়ে পাঠানোর চেষ্টা (queue worker পরে এটাই ডাকবে)।
     * Log mode-এ: log লিখে provider_key='log' বসে, status queued-ই থাকে —
     * আসল gateway চালু হলে সেই message-গুলোই পাঠানো যাবে।
     * আসল gateway fail করলে credit refund ledger দিয়ে ফেরত।
     *
     * @return array{processed: int, sent: int, failed: int, logged: int}
     */
    public function processQueued(?Institute $institute = null, int $limit = 100): array
    {
        $gateway = app(SmsGatewayInterface::class);
        $query = SmsMessage::withoutGlobalScopes()
            ->where('status', SmsMessageStatus::Queued)
            ->orderBy('id')
            ->limit($limit);
        if ($institute) {
            $query->where('institute_id', $institute->id);
        }
        if ($gateway instanceof LogSmsGateway) {
            $query->whereNull('provider_key'); // আগেই log করা message আবার log নয়
        }

        $result = ['processed' => 0, 'sent' => 0, 'failed' => 0, 'logged' => 0];
        foreach ($query->get() as $message) {
            $result['processed']++;
            $send = $gateway->send($message);

            if ($send->queuedOnly) {
                $message->update(['provider_key' => 'log']);
                $result['logged']++;
            } elseif ($send->success) {
                $message->update([
                    'status' => SmsMessageStatus::Sent,
                    'provider_key' => $send->providerKey,
                    'provider_message_id' => $send->providerMessageId,
                    'sent_at' => now(),
                ]);
                $result['sent']++;
            } else {
                DB::transaction(function () use ($message, $send) {
                    $message->update([
                        'status' => SmsMessageStatus::Failed,
                        'provider_key' => $send->providerKey,
                        'failure_reason' => $send->failureReason,
                    ]);
                    $wallet = SmsWallet::withoutGlobalScopes()->where('institute_id', $message->institute_id)->lockForUpdate()->first();
                    if ($wallet && $message->credits_charged > 0) {
                        $wallet->balance_credits += $message->credits_charged;
                        $wallet->total_used_credits = max(0, $wallet->total_used_credits - $message->credits_charged);
                        $wallet->save();
                        SmsWalletTransaction::create([
                            'institute_id' => $message->institute_id,
                            'sms_wallet_id' => $wallet->id,
                            'type' => SmsWalletTransactionType::Refund,
                            'credits' => $message->credits_charged,
                            'balance_after' => $wallet->balance_credits,
                            'status' => SmsWalletTransactionStatus::Completed,
                            'related_sms_message_id' => $message->id,
                            'notes' => 'SMS sending failed — credit refunded',
                        ]);
                    }
                });
                $result['failed']++;
            }
        }

        return $result;
    }
}
