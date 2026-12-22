<?php

namespace App\Modules\Fee\Services;

use App\Enums\AccountTransactionDirection;
use App\Enums\EnrollmentStatus;
use App\Enums\FeeInvoiceStatus;
use App\Enums\FeePaymentStatus;
use App\Enums\PaymentAccountType;
use App\Enums\PaymentMethod;
use App\Enums\SmsTriggerType;
use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Models\StudentEnrollment;
use App\Modules\Fee\Models\AccountTransaction;
use App\Modules\Fee\Models\FeeCategory;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\FeeInvoiceItem;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Fee\Models\FeeStructure;
use App\Modules\Fee\Models\PaymentAccount;
use App\Modules\Fee\Models\PaymentAllocation;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Services\SmsService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fee collection (ERD D11, 72–78, 84): invoice + item + payment + allocation
 * + account ledger। সরাসরি balance বদল নয় — সব টাকা চলাচল ledger-এ।
 *
 * - Monthly invoice: enrollment-এর monthly_fee_amount override, না থাকলে
 *   fee_structure (batch > class), discount_percent অনুযায়ী ছাড়।
 *   এক student-এর এক মাসে একটাই invoice (duplicate generation আটকায়)।
 * - Payment: সবচেয়ে পুরনো বকেয়া আগে শোধ (FIFO allocation), partial চলবে।
 *   মোট বকেয়ার বেশি payment নেওয়া যাবে না (advance-এর জন্য আগে invoice
 *   তৈরি করে নিতে হবে — allocation যোগফল = payment amount নিয়ম, ERD 78)।
 * - Cancel: reversal ledger row, পুরনো row মোছা/বদলানো নয়।
 */
class FeeService
{
    public const DEFAULT_CATEGORIES = [
        ['Admission Fee', 'admission', false, 1],
        ['Monthly Tuition', 'monthly_tuition', true, 2],
        ['Exam Fee', 'exam', false, 3],
        ['Books/Sheets (Material)', 'material', false, 4],
        ['Other', 'other', false, 5],
    ];

    public function __construct(private readonly SmsService $sms) {}

    /** Default fee category + নগদ ক্যাশ account — idempotent */
    public function ensureDefaults(Institute $institute): void
    {
        foreach (self::DEFAULT_CATEGORIES as [$name, $slug, $recurring, $sort]) {
            FeeCategory::withoutGlobalScopes()->updateOrCreate(
                ['institute_id' => $institute->id, 'slug' => $slug],
                ['name' => $name, 'is_recurring' => $recurring, 'sort_order' => $sort, 'status' => 'active'],
            );
        }
        $cash = PaymentAccount::withoutGlobalScopes()->firstOrCreate(
            ['institute_id' => $institute->id, 'type' => PaymentAccountType::Cash->value],
            ['name' => 'Cash', 'opening_balance' => 0, 'current_balance' => 0, 'status' => 'active'],
        );
        if ($cash->name === 'নগদ ক্যাশ') {
            $cash->update(['name' => 'Cash']);
        }
    }

    public function monthlyTuitionCategory(Institute $institute): FeeCategory
    {
        $this->ensureDefaults($institute);

        return FeeCategory::withoutGlobalScopes()
            ->where('institute_id', $institute->id)->where('slug', 'monthly_tuition')->firstOrFail();
    }

    // --------------------------------------------------------------- invoice

    /**
     * হাতে invoice তৈরি।
     *
     * @param  list<array{fee_category_id: int, amount: float, discount_amount?: float, description?: ?string}>  $items
     * @param  array{billing_month?: ?string, issue_date?: string, due_date?: string, discount_amount?: float, notes?: ?string, generated_by?: string}  $options
     */
    public function createInvoice(Student $student, array $items, array $options = []): FeeInvoice
    {
        if ($items === []) {
            throw new DomainException('An invoice must have at least one item.');
        }

        return DB::transaction(function () use ($student, $items, $options) {
            $subtotal = 0.0;
            $itemDiscount = 0.0;
            $prepared = [];
            foreach ($items as $item) {
                $category = FeeCategory::withoutGlobalScopes()
                    ->where('institute_id', $student->institute_id)
                    ->find($item['fee_category_id']);
                if (! $category) {
                    throw new DomainException('This fee category does not belong to this institute.');
                }
                $amount = $this->money($item['amount']);
                $discount = $this->money($item['discount_amount'] ?? 0);
                if ($amount <= 0 || $discount < 0 || $discount > $amount) {
                    throw new DomainException('Item amount must be positive and discount cannot exceed the amount.');
                }
                $subtotal += $amount;
                $itemDiscount += $discount;
                $prepared[] = [$category, $amount, $discount, $item['description'] ?? null];
            }

            $extraDiscount = $this->money($options['discount_amount'] ?? 0);
            $discountTotal = $this->money($itemDiscount + $extraDiscount);
            $total = $this->money($subtotal - $discountTotal);
            if ($total < 0) {
                throw new DomainException('Total discount cannot exceed the invoice total.');
            }

            $issueDate = $options['issue_date'] ?? now()->toDateString();
            $invoice = FeeInvoice::create([
                'institute_id' => $student->institute_id,
                'student_id' => $student->id,
                'branch_id' => $student->branch_id,
                'invoice_number' => $this->nextNumber(FeeInvoice::class, $student->institute_id, 'invoice_number', 'INV'),
                'billing_month' => $options['billing_month'] ?? null,
                'issue_date' => $issueDate,
                'due_date' => $options['due_date'] ?? Carbon::parse($issueDate)->addDays(10)->toDateString(),
                'subtotal' => $this->money($subtotal),
                'discount_amount' => $discountTotal,
                'total_amount' => $total,
                'paid_amount' => 0,
                'due_amount' => $total,
                'status' => $total <= 0 ? FeeInvoiceStatus::Waived : FeeInvoiceStatus::Unpaid,
                'notes' => $options['notes'] ?? null,
                'generated_by' => $options['generated_by'] ?? 'manual',
            ]);

            foreach ($prepared as [$category, $amount, $discount, $description]) {
                FeeInvoiceItem::create([
                    'institute_id' => $student->institute_id,
                    'fee_invoice_id' => $invoice->id,
                    'fee_category_id' => $category->id,
                    'description' => $description,
                    'amount' => $amount,
                    'discount_amount' => $discount,
                    'net_amount' => $this->money($amount - $discount),
                ]);
            }

            return $invoice->refresh();
        });
    }

    /**
     * মাসিক ফি invoice তৈরি (সব সক্রিয় enrollment, বা নির্দিষ্ট batch)।
     * যার invoice আগেই আছে সে skipped — আবার চালালেও duplicate হবে না।
     *
     * @return array{created: int, skipped: int, warnings: list<string>, invoices: list<FeeInvoice>}
     */
    public function generateMonthlyInvoices(Institute $institute, string $billingMonth, ?Batch $batch = null, int $dueDay = 10): array
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $billingMonth)) {
            throw new DomainException('Billing month must be in YYYY-MM format (e.g. 2027-01).');
        }
        if ($batch && $batch->institute_id !== $institute->id) {
            throw new DomainException('This batch does not belong to this institute.');
        }
        $category = $this->monthlyTuitionCategory($institute);
        $monthStart = Carbon::createFromFormat('Y-m-d', $billingMonth.'-01');
        $dueDate = $monthStart->copy()->day(min($dueDay, $monthStart->daysInMonth))->toDateString();

        $enrollments = StudentEnrollment::withoutGlobalScopes()
            ->where('institute_id', $institute->id)
            ->where('status', EnrollmentStatus::Active)
            ->when($batch, fn ($q) => $q->where('batch_id', $batch->id))
            ->with(['student', 'batch'])
            ->get();

        $created = $skipped = 0;
        $warnings = [];
        $invoices = [];

        foreach ($enrollments->groupBy('student_id') as $studentEnrollments) {
            $student = $studentEnrollments->first()->student;
            if (! $student) {
                continue;
            }
            $exists = FeeInvoice::withoutGlobalScopes()
                ->where('institute_id', $institute->id)
                ->where('student_id', $student->id)
                ->where('billing_month', $billingMonth)
                ->exists();
            if ($exists) {
                $skipped++;

                continue;
            }

            $items = [];
            foreach ($studentEnrollments as $enrollment) {
                $amount = $enrollment->monthly_fee_amount !== null
                    ? (float) $enrollment->monthly_fee_amount
                    : $this->structureAmount($institute, $category, $enrollment, $monthStart);
                if ($amount === null || $amount <= 0) {
                    $warnings[] = "{$student->name_en} ({$enrollment->batch?->name}): monthly fee is not set — set a fee on the enrollment or add a fee structure.";

                    continue;
                }
                $discount = $this->money($amount * (float) $enrollment->discount_percent / 100);
                $items[] = [
                    'fee_category_id' => $category->id,
                    'amount' => $amount,
                    'discount_amount' => $discount,
                    'description' => "Tuition for {$billingMonth} — {$enrollment->batch?->name}",
                ];
            }
            if ($items === []) {
                $skipped++;

                continue;
            }

            $invoices[] = $this->createInvoice($student, $items, [
                'billing_month' => $billingMonth,
                'issue_date' => $monthStart->toDateString(),
                'due_date' => $dueDate,
                'generated_by' => 'bulk',
            ]);
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped, 'warnings' => $warnings, 'invoices' => $invoices];
    }

    private function structureAmount(Institute $institute, FeeCategory $category, StudentEnrollment $enrollment, Carbon $monthStart): ?float
    {
        $base = FeeStructure::withoutGlobalScopes()
            ->where('institute_id', $institute->id)
            ->where('fee_category_id', $category->id)
            ->where('billing_cycle', 'monthly')
            ->where('status', 'active')
            ->where('effective_from', '<=', $monthStart->copy()->endOfMonth()->toDateString())
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $monthStart->toDateString()));

        $structure = (clone $base)->where('batch_id', $enrollment->batch_id)->latest('effective_from')->first()
            ?? (clone $base)->whereNull('batch_id')
                ->where('academic_class_id', $enrollment->batch?->academic_class_id)
                ->latest('effective_from')->first()
            ?? (clone $base)->whereNull('batch_id')->whereNull('academic_class_id')->latest('effective_from')->first();

        return $structure ? (float) $structure->amount : null;
    }

    // --------------------------------------------------------------- payment

    /**
     * ফি জমা নেওয়া: receipt নম্বর + FIFO allocation + ledger + (balance
     * থাকলে) guardian-কে রসিদ SMS queue। Partial payment চলবে।
     *
     * @param  array{paid_on?: string, transaction_reference?: ?string, received_by?: ?int, notes?: ?string, send_sms?: bool, invoice_ids?: list<int>}  $options
     * @return array{payment: FeePayment, sms_queued: int, warnings: list<string>}
     */
    public function receivePayment(Student $student, float $amount, PaymentAccount $account, PaymentMethod $method = PaymentMethod::Cash, array $options = []): array
    {
        $amount = $this->money($amount);
        if ($amount <= 0) {
            throw new DomainException('Payment amount must be positive.');
        }
        if ($account->institute_id !== $student->institute_id) {
            throw new DomainException('This payment account does not belong to this institute.');
        }

        $payment = DB::transaction(function () use ($student, $amount, $account, $method, $options) {
            $invoices = FeeInvoice::withoutGlobalScopes()
                ->where('institute_id', $student->institute_id)
                ->where('student_id', $student->id)
                ->due()
                ->when(! empty($options['invoice_ids']), fn ($q) => $q->whereIn('id', $options['invoice_ids']))
                ->orderBy('due_date')->orderBy('id')
                ->lockForUpdate()
                ->get();

            $totalDue = $this->money($invoices->sum(fn ($i) => (float) $i->due_amount));
            if ($totalDue <= 0) {
                throw new DomainException("{$student->name_en} has no outstanding dues — create an invoice before receiving payment.");
            }
            if ($amount > $totalDue + 0.001) {
                throw new DomainException("Payment (Tk {$amount}) cannot exceed total dues (Tk {$totalDue}). To take an advance, create next month's invoice first.");
            }

            $paidOn = $options['paid_on'] ?? now()->toDateString();
            $payment = FeePayment::create([
                'institute_id' => $student->institute_id,
                'student_id' => $student->id,
                'branch_id' => $student->branch_id,
                'payment_account_id' => $account->id,
                'receipt_number' => $this->nextNumber(FeePayment::class, $student->institute_id, 'receipt_number', 'RCP'),
                'amount' => $amount,
                'method' => $method,
                'transaction_reference' => $options['transaction_reference'] ?? null,
                'paid_on' => $paidOn,
                'status' => FeePaymentStatus::Completed,
                'received_by' => $options['received_by'] ?? null,
                'notes' => $options['notes'] ?? null,
            ]);

            $remaining = $amount;
            foreach ($invoices as $invoice) {
                if ($remaining <= 0) {
                    break;
                }
                $allocated = $this->money(min($remaining, (float) $invoice->due_amount));
                PaymentAllocation::create([
                    'institute_id' => $student->institute_id,
                    'fee_payment_id' => $payment->id,
                    'fee_invoice_id' => $invoice->id,
                    'allocated_amount' => $allocated,
                ]);
                $remaining = $this->money($remaining - $allocated);
                $this->recalculateInvoice($invoice);
            }

            $this->postLedger($account, AccountTransactionDirection::In, $amount, 'fee_payment', $payment->id, $paidOn,
                "Fee received — {$student->name_en} (receipt {$payment->receipt_number})", $student->branch_id, $options['received_by'] ?? null);

            return $payment->refresh();
        });

        $smsQueued = 0;
        $warnings = [];
        if ($options['send_sms'] ?? true) {
            $institute = Institute::findOrFail($student->institute_id);
            $result = $this->sms->queueToStudentGuardians($institute, $student, SmsTriggerType::FeeReceipt, [
                'amount' => number_format((float) $payment->amount, 0),
                'receipt_number' => $payment->receipt_number,
                'due_amount' => number_format($this->studentDueTotal($student), 0),
            ], ['related_type' => 'fee_payment', 'related_id' => $payment->id]);
            $smsQueued = $result['queued'];
            $warnings = $result['warnings'];
        }

        return ['payment' => $payment, 'sms_queued' => $smsQueued, 'warnings' => $warnings];
    }

    /** Payment বাতিল: reversal ledger + invoice-এর বকেয়া ফেরত (ERD 84) */
    public function cancelPayment(FeePayment $payment, ?string $reason = null, ?User $cancelledBy = null): FeePayment
    {
        return DB::transaction(function () use ($payment, $reason, $cancelledBy) {
            $payment = FeePayment::withoutGlobalScopes()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === FeePaymentStatus::Cancelled) {
                throw new DomainException('This payment has already been cancelled.');
            }
            $payment->update([
                'status' => FeePaymentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $cancelledBy?->id,
                'cancellation_reason' => $reason,
            ]);

            $account = PaymentAccount::withoutGlobalScopes()->findOrFail($payment->payment_account_id);
            $this->postLedger($account, AccountTransactionDirection::Out, (float) $payment->amount, 'fee_payment_reversal', $payment->id,
                now()->toDateString(), "Fee payment cancelled — receipt {$payment->receipt_number}".($reason ? " ({$reason})" : ''),
                $payment->branch_id, $cancelledBy?->id);

            foreach ($payment->allocations()->with('invoice')->get() as $allocation) {
                if ($allocation->invoice) {
                    $this->recalculateInvoice($allocation->invoice);
                }
            }

            return $payment->refresh();
        });
    }

    /** ছাড়/মওকুফ: বকেয়া পর্যন্ত ছাড় দেওয়া যাবে; পুরো বকেয়া মওকুফ হলে status waived/paid */
    public function applyDiscount(FeeInvoice $invoice, float $amount, ?string $reason = null): FeeInvoice
    {
        $amount = $this->money($amount);

        return DB::transaction(function () use ($invoice, $amount, $reason) {
            $invoice = FeeInvoice::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->status === FeeInvoiceStatus::Cancelled) {
                throw new DomainException('Discount cannot be applied to a cancelled invoice.');
            }
            if ($amount <= 0 || $amount > (float) $invoice->due_amount + 0.001) {
                throw new DomainException("Discount must be within the due amount (Tk {$invoice->due_amount}).");
            }
            $invoice->discount_amount = $this->money((float) $invoice->discount_amount + $amount);
            $invoice->total_amount = $this->money((float) $invoice->total_amount - $amount);
            if ($reason) {
                $invoice->notes = trim(($invoice->notes ?? '')."\nDiscount/waiver Tk {$amount}: {$reason}");
            }
            $invoice->save();

            return $this->recalculateInvoice($invoice);
        });
    }

    public function waiveInvoice(FeeInvoice $invoice, ?string $reason = null): FeeInvoice
    {
        return $this->applyDiscount($invoice, (float) $invoice->due_amount, $reason ?? 'Full waiver');
    }

    public function cancelInvoice(FeeInvoice $invoice, ?string $reason = null): FeeInvoice
    {
        if ((float) $invoice->paid_amount > 0) {
            throw new DomainException('An invoice with payments cannot be cancelled — cancel the payment first.');
        }
        $invoice->update([
            'status' => FeeInvoiceStatus::Cancelled,
            'notes' => trim(($invoice->notes ?? '')."\nCancelled: ".($reason ?? '')),
        ]);

        return $invoice->refresh();
    }

    /** paid/due/status allocation থেকে আবার হিসাব (cancelled payment বাদ) */
    public function recalculateInvoice(FeeInvoice $invoice): FeeInvoice
    {
        $paid = $this->money((float) PaymentAllocation::withoutGlobalScopes()
            ->where('payment_allocations.fee_invoice_id', $invoice->id)
            ->join('fee_payments', 'fee_payments.id', '=', 'payment_allocations.fee_payment_id')
            ->where('fee_payments.status', FeePaymentStatus::Completed->value)
            ->sum('payment_allocations.allocated_amount'));

        $invoice->paid_amount = $paid;
        $invoice->due_amount = $this->money(max(0, (float) $invoice->total_amount - $paid));
        if ($invoice->status !== FeeInvoiceStatus::Cancelled) {
            $invoice->status = match (true) {
                (float) $invoice->due_amount <= 0 && $paid > 0 => FeeInvoiceStatus::Paid,
                (float) $invoice->due_amount <= 0 => FeeInvoiceStatus::Waived,
                $paid > 0 => FeeInvoiceStatus::PartiallyPaid,
                default => FeeInvoiceStatus::Unpaid,
            };
        }
        $invoice->save();

        return $invoice->refresh();
    }

    // ------------------------------------------------------------------ due

    /** @return Collection<int, FeeInvoice> বকেয়া তালিকা (সবচেয়ে পুরনো due আগে) */
    public function dueList(Institute $institute, ?int $branchId = null): Collection
    {
        return FeeInvoice::withoutGlobalScopes()
            ->where('institute_id', $institute->id)
            ->due()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->with('student')
            ->orderBy('due_date')->orderBy('id')
            ->get();
    }

    public function studentDueTotal(Student $student): float
    {
        return $this->money((float) FeeInvoice::withoutGlobalScopes()
            ->where('institute_id', $student->institute_id)
            ->where('student_id', $student->id)
            ->due()
            ->sum('due_amount'));
    }

    /** @return array{total: float, count: int, by_method: array<string, float>} */
    public function collectionSummary(Institute $institute, string $from, string $to): array
    {
        $payments = FeePayment::withoutGlobalScopes()
            ->where('institute_id', $institute->id)
            ->where('status', FeePaymentStatus::Completed)
            ->whereBetween('paid_on', [$from, $to])
            ->get();

        return [
            'total' => $this->money($payments->sum(fn ($p) => (float) $p->amount)),
            'count' => $payments->count(),
            'by_method' => $payments->groupBy(fn ($p) => $p->method->value)
                ->map(fn ($group) => $this->money($group->sum(fn ($p) => (float) $p->amount)))->all(),
        ];
    }

    // -------------------------------------------------------------- internal

    private function postLedger(PaymentAccount $account, AccountTransactionDirection $direction, float $amount, string $sourceType, int $sourceId, string $date, ?string $description, ?int $branchId, ?int $createdBy): AccountTransaction
    {
        $account = PaymentAccount::withoutGlobalScopes()->lockForUpdate()->findOrFail($account->id);
        $account->current_balance = $this->money((float) $account->current_balance
            + ($direction === AccountTransactionDirection::In ? $amount : -$amount));
        $account->save();

        return AccountTransaction::create([
            'institute_id' => $account->institute_id,
            'payment_account_id' => $account->id,
            'branch_id' => $branchId ?? $account->branch_id,
            'direction' => $direction,
            'amount' => $this->money($amount),
            'balance_after' => $account->current_balance,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'transaction_date' => $date,
            'description' => $description,
            'created_by' => $createdBy,
        ]);
    }

    /** যেমন INV-2027-0001 / RCP-2027-0001 — institute অনুযায়ী ক্রমিক */
    private function nextNumber(string $modelClass, int $instituteId, string $column, string $prefix): string
    {
        $year = now()->year;
        $sequence = $modelClass::withoutGlobalScopes()->withTrashed()
            ->where('institute_id', $instituteId)->count() + 1;

        do {
            $number = sprintf('%s-%d-%04d', $prefix, $year, $sequence++);
        } while ($modelClass::withoutGlobalScopes()->withTrashed()
            ->where('institute_id', $instituteId)->where($column, $number)->exists());

        return $number;
    }

    private function money(float|int|string $value): float
    {
        return round((float) $value, 2);
    }
}
