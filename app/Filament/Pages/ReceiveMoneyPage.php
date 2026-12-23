<?php

namespace App\Filament\Pages;

use App\Enums\PaymentMethod;
use App\Filament\Support\BaseFormPage;
use App\Modules\Admission\Models\Student;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\PaymentAccount;
use App\Modules\Fee\Services\FeeService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/**
 * Receive Money — the simple CoachingSheba-style counter flow:
 * search student (name / ID / guardian phone) → due shows and the amount
 * auto-fills with the total due → Receive → receipt PDF download/print
 * to hand to the student.
 */
class ReceiveMoneyPage extends BaseFormPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Receive Money';

    protected static ?string $title = 'Receive Money';

    protected static ?string $slug = 'receive-money';

    public string $submitLabel = 'Receive Money';

    public ?int $lastPaymentId = null;

    public ?string $lastReceiptNumber = null;

    /** Student options: name (code) — guardian phone — Due Tk X, searchable. */
    protected function studentOptions(bool $activeOnly = false): array
    {
        $instituteId = $this->instituteId() ?? 0;
        $dues = FeeInvoice::withoutGlobalScopes()
            ->where('institute_id', $instituteId)->due()
            ->groupBy('student_id')->selectRaw('student_id, SUM(due_amount) as total_due')
            ->pluck('total_due', 'student_id');

        return Student::withoutGlobalScopes()
            ->where('institute_id', $instituteId)
            ->with(['guardians' => fn ($q) => $q->withoutGlobalScopes()])
            ->orderBy('name_en')->get()
            ->mapWithKeys(function (Student $student) use ($dues) {
                $phone = $student->guardians->first()?->phone ?? $student->phone;
                $label = $student->name_en.' ('.$student->student_code.')'
                    .($phone ? ' — '.$phone : '')
                    .' — Due Tk '.number_format((float) ($dues[$student->id] ?? 0), 0);

                return [$student->id => $label];
            })->all();
    }

    private function dueFor(?int $studentId): float
    {
        if (! $studentId) {
            return 0;
        }

        return (float) FeeInvoice::withoutGlobalScopes()
            ->where('institute_id', $this->instituteId() ?? 0)
            ->where('student_id', $studentId)->due()->sum('due_amount');
    }

    protected function defaults(): array
    {
        $cash = PaymentAccount::withoutGlobalScopes()
            ->where('institute_id', $this->instituteId() ?? 0)
            ->where('status', 'active')->where('type', 'cash')->first();

        return [
            'method' => PaymentMethod::Cash->value,
            'paid_on' => now()->toDateString(),
            'send_sms' => true,
            'payment_account_id' => $cash?->id,
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Select::make('student_id')->label('Search Student (name / ID / guardian phone)')
                ->required()->searchable()->live()
                ->options(fn () => $this->studentOptions())
                ->afterStateUpdated(function ($state, Set $set) {
                    // Auto-fill the full due; partial payment = just edit it.
                    $due = $this->dueFor($state ? (int) $state : null);
                    $set('amount', $due > 0 ? (string) (int) $due : null);
                }),
            Placeholder::make('due_summary')->label('Due')
                ->content(function (Get $get) {
                    $studentId = $get('student_id');
                    if (! $studentId) {
                        return 'Select a student to see the due bills.';
                    }
                    $bills = FeeInvoice::withoutGlobalScopes()
                        ->where('institute_id', $this->instituteId() ?? 0)
                        ->where('student_id', $studentId)->due()
                        ->orderBy('due_date')->get();
                    if ($bills->isEmpty()) {
                        return new HtmlString('<b style="color:#0EA968">No due — all bills are paid.</b>');
                    }
                    $lines = $bills->map(fn ($bill) => e($bill->billing_month ?? $bill->title ?? 'Bill')
                        .' — Tk '.number_format((float) $bill->due_amount, 0)
                        .($bill->due_date ? ' (due '.e($bill->due_date->format('d/m/Y')).')' : ''))
                        ->implode('<br>');
                    $amount = (float) ($get('amount') ?? 0);
                    $total = (float) $bills->sum('due_amount');
                    $after = $amount > 0
                        ? '<br>After this payment: <b>Tk '.number_format(max(0, $total - $amount), 0).'</b>'
                        : '';

                    return new HtmlString($lines.'<br><b>Total Due: Tk '.number_format($total, 0).'</b>'.$after);
                }),
            TextInput::make('amount')->label('Amount Received (Tk)')->numeric()->required()
                ->minValue(1)->live(onBlur: true)
                ->helperText('Auto-filled with the total due. Type a smaller amount for a partial payment.'),
            Select::make('method')->label('Method')->options(PaymentMethod::options())
                ->default(PaymentMethod::Cash->value)->required()->live(),
            TextInput::make('transaction_reference')->label('TrxID / Reference')->maxLength(100)
                ->visible(fn (Get $get) => in_array($get('method'), ['bkash', 'nagad', 'rocket', 'bank'], true))
                ->required(fn (Get $get) => in_array($get('method'), ['bkash', 'nagad', 'rocket', 'bank'], true)),
            Select::make('payment_account_id')->label('Deposit Account')->required()
                ->options(fn () => PaymentAccount::withoutGlobalScopes()
                    ->where('institute_id', $this->instituteId() ?? 0)
                    ->where('status', 'active')->orderBy('name')->pluck('name', 'id')),
            DatePicker::make('paid_on')->label('Date')->default(now())->required()->maxDate(now()),
            Toggle::make('send_sms')->label('Send receipt SMS to guardian (queue)')->default(true),
        ]);
    }

    public function downloadLinks(): array
    {
        if (! $this->lastPaymentId) {
            return [];
        }

        return [
            'Download Receipt PDF ('.$this->lastReceiptNumber.')' => route('documents.fee-receipt', $this->lastPaymentId),
            'Print Receipt' => route('documents.fee-receipt', $this->lastPaymentId).'?print=1',
        ];
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $instituteId = $this->instituteId() ?? 0;
        $student = Student::withoutGlobalScopes()
            ->where('institute_id', $instituteId)->find($data['student_id'] ?? null);
        $account = PaymentAccount::withoutGlobalScopes()
            ->where('institute_id', $instituteId)->find($data['payment_account_id'] ?? null);
        if (! $student || ! $account) {
            $this->fail('Student or account not found for this institute.');

            return;
        }

        try {
            $result = app(FeeService::class)->receivePayment(
                $student, (float) $data['amount'], $account,
                PaymentMethod::from($data['method']),
                [
                    'paid_on' => $data['paid_on'],
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'received_by' => auth()->id(),
                    'send_sms' => (bool) ($data['send_sms'] ?? true),
                ],
            );
        } catch (\DomainException $e) {
            $this->fail($e->getMessage());

            return;
        }

        $this->lastPaymentId = $result['payment']->id;
        $this->lastReceiptNumber = $result['payment']->receipt_number;
        $this->ok('Money received — receipt no. '.$this->lastReceiptNumber
            .'. Download or print the receipt PDF below and give it to the student.'
            .($result['warnings'] ? ' '.implode(' ', $result['warnings']) : ''));
        $this->form->fill($this->defaults());
    }
}
