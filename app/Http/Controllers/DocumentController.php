<?php

namespace App\Http\Controllers;

use App\Enums\FeeInvoiceStatus;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Finance\Models\FinanceRecord;
use App\Modules\Hr\Models\AdvanceSalary;
use App\Modules\Hr\Models\SalaryPayment;
use App\Modules\Platform\Models\Institute;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Downloadable PDF documents: blank admission form, fee receipt, due list.
 * Every document is scoped to the signed-in user's institute (tenant),
 * so one institute can never download another institute's receipt/due list.
 */
class DocumentController extends Controller
{
    private function institute(Request $request): Institute
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')), 403);

        $institute = $user->institute_id
            ? Institute::withoutGlobalScopes()->find($user->institute_id)
            : Institute::withoutGlobalScopes()->orderBy('id')->first();

        abort_unless($institute, 404);

        return $institute;
    }

    /** ?print=1 opens the PDF inline in the browser for printing; otherwise download. */
    private function pdfResponse($pdf, string $filename, Request $request): Response
    {
        return $request->boolean('print')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    public function admissionForm(Request $request): Response
    {
        $institute = $this->institute($request);

        return $this->pdfResponse(
            Pdf::loadView('documents.admission-form', ['institute' => $institute])->setPaper('a4'),
            'admission-form.pdf', $request);
    }

    /** Filled admission form for one student (print format, tenant-scoped). */
    public function studentAdmission(Request $request, int $student): Response
    {
        $institute = $this->institute($request);
        $record = \App\Modules\Admission\Models\Student::withoutGlobalScopes()
            ->with(['guardians' => fn ($q) => $q->withoutGlobalScopes(),
                'branch' => fn ($q) => $q->withoutGlobalScopes(),
                'enrollments' => fn ($q) => $q->withoutGlobalScopes()->with(['batch' => fn ($b) => $b->withoutGlobalScopes()])])
            ->where('institute_id', $institute->id)
            ->findOrFail($student);

        return $this->pdfResponse(
            Pdf::loadView('documents.student-admission', ['institute' => $institute, 'student' => $record])->setPaper('a4'),
            'admission-'.$record->student_code.'.pdf', $request);
    }

    public function feeReceipt(Request $request, int $payment): Response
    {
        $institute = $this->institute($request);

        $record = FeePayment::withoutGlobalScopes()
            ->with(['student' => fn ($q) => $q->withoutGlobalScopes(), 'branch', 'paymentAccount'])
            ->where('institute_id', $institute->id)
            ->findOrFail($payment);

        $dueAfter = (float) FeeInvoice::withoutGlobalScopes()
            ->where('institute_id', $institute->id)
            ->where('student_id', $record->student_id)
            ->where('status', '!=', FeeInvoiceStatus::Cancelled->value)
            ->sum('due_amount');

        return $this->pdfResponse(Pdf::loadView('documents.fee-receipt', [
            'institute' => $institute,
            'payment' => $record,
            'dueAfter' => $dueAfter,
        ])->setPaper('a4'), 'fee-receipt-'.$record->receipt_number.'.pdf', $request);
    }

    public function dueList(Request $request): Response
    {
        $institute = $this->institute($request);

        $invoices = FeeInvoice::withoutGlobalScopes()
            ->with(['student' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('institute_id', $institute->id)
            ->where('due_amount', '>', 0)
            ->where('status', '!=', FeeInvoiceStatus::Cancelled->value)
            ->orderBy('due_date')
            ->get();

        return $this->pdfResponse(Pdf::loadView('documents.due-list', [
            'institute' => $institute,
            'invoices' => $invoices,
            'totalDue' => (float) $invoices->sum('due_amount'),
        ])->setPaper('a4', 'landscape'), 'due-list-'.now()->format('Y-m-d').'.pdf', $request);
    }

    private function period(Request $request): array
    {
        $from = $request->query('from') ?: now()->startOfMonth()->toDateString();
        $to = $request->query('to') ?: now()->toDateString();
        if ($request->query('month')) {
            $from = $request->query('month').'-01';
            $to = date('Y-m-t', strtotime($from));
        }
        return [$from, $to];
    }

    public function accountantReport(Request $request): Response
    {
        $institute = $this->institute($request);
        [$from, $to] = $this->period($request);
        $scope = fn ($q) => $q->withoutGlobalScopes()->where('institute_id', $institute->id);
        $payments = $scope(FeePayment::query())->with(['student' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('status', 'completed')->whereBetween('paid_on', [$from, $to.' 23:59:59'])->orderBy('paid_on')->get();
        $incomes = $scope(FinanceRecord::query())->with(['category' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('type', 'income')->whereBetween('record_date', [$from, $to.' 23:59:59'])->orderBy('record_date')->get();
        $expenses = $scope(FinanceRecord::query())->with(['category' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('type', 'expense')->whereBetween('record_date', [$from, $to.' 23:59:59'])->orderBy('record_date')->get();
        $salaries = $scope(SalaryPayment::query())->whereBetween('paid_on', [$from, $to.' 23:59:59'])->orderBy('paid_on')->get();
        $due = (float) $scope(FeeInvoice::query())->where('status', '!=', FeeInvoiceStatus::Cancelled->value)->sum('due_amount');
        $advance = (float) $scope(AdvanceSalary::query())->where('status', 'paid')->sum('amount');
        $fee = (float) $payments->sum('amount'); $inc = (float) $incomes->sum('amount');
        $exp = (float) $expenses->sum('amount'); $sal = (float) $salaries->sum('amount');
        return $this->pdfResponse(Pdf::loadView('documents.accountant-report', [
            'institute' => $institute, 'from' => $from, 'to' => $to,
            'payments' => $payments, 'incomes' => $incomes, 'expenses' => $expenses, 'salaries' => $salaries,
            'summary' => ['Fee Collected' => $fee, 'Other Income' => $inc, 'Total In' => $fee + $inc,
                'Expense' => $exp, 'Salary Paid' => $sal, 'Advance Salary Paid' => $advance,
                'Net (In - Expense - Salary)' => $fee + $inc - $exp - $sal, 'Total Fee Due' => $due],
        ])->setPaper('a4'), 'accountant-report-'.$from.'-to-'.$to.'.pdf', $request);
    }

    private function paymentRows(Request $request, Institute $institute): array
    {
        [$from, $to] = $this->period($request);
        $payments = FeePayment::withoutGlobalScopes()
            ->with(['student' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('institute_id', $institute->id)
            ->when($request->query('student_id'), fn ($q, $id) => $q->where('student_id', $id))
            ->whereBetween('paid_on', [$from, $to.' 23:59:59'])->orderBy('paid_on')->get();
        $due = (float) FeeInvoice::withoutGlobalScopes()->where('institute_id', $institute->id)
            ->when($request->query('student_id'), fn ($q, $id) => $q->where('student_id', $id))
            ->where('status', '!=', FeeInvoiceStatus::Cancelled->value)->sum('due_amount');
        return [$from, $to, $payments, $due];
    }

    public function paymentReportPdf(Request $request): Response
    {
        $institute = $this->institute($request);
        [$from, $to, $payments, $due] = $this->paymentRows($request, $institute);
        return $this->pdfResponse(Pdf::loadView('documents.payment-report', [
            'institute' => $institute, 'from' => $from, 'to' => $to, 'payments' => $payments,
            'studentName' => $payments->first()?->student?->name_en,
            'total' => (float) $payments->where('status.value', 'completed')->sum('amount') ?: (float) $payments->sum('amount'),
            'totalDue' => $due,
        ])->setPaper('a4', 'landscape'), 'payment-report-'.$from.'-to-'.$to.'.pdf', $request);
    }

    public function paymentReportExcel(Request $request): Response
    {
        $institute = $this->institute($request);
        [$from, $to, $payments, $due] = $this->paymentRows($request, $institute);
        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1);
        $rows = '';
        foreach ($payments as $p) {
            $cells = [$p->paid_on, $p->receipt_number, $p->student?->name_en, $p->student?->student_code,
                $p->method?->label() ?? $p->method, $p->status?->label() ?? $p->status, number_format((float) $p->amount, 2, '.', '')];
            $rows .= '<Row>'.implode('', array_map(fn ($c) => '<Cell><Data ss:Type="'.(is_numeric($c) ? 'Number' : 'String').'">'.$esc($c).'</Data></Cell>', $cells)).'</Row>';
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
            .'<Worksheet ss:Name="Payment Report"><Table>'
            .'<Row>'.implode('', array_map(fn ($h) => '<Cell><Data ss:Type="String">'.$esc($h).'</Data></Cell>',
                ['Date', 'Receipt', 'Student', 'Code', 'Method', 'Status', 'Amount (Tk)'])).'</Row>'
            .$rows
            .'<Row><Cell><Data ss:Type="String">Total Due</Data></Cell><Cell/><Cell/><Cell/><Cell/><Cell/>'
            .'<Cell><Data ss:Type="Number">'.number_format($due, 2, '.', '').'</Data></Cell></Row>'
            .'</Table></Worksheet></Workbook>';
        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="payment-report-'.$from.'-to-'.$to.'.xls"',
        ]);
    }
}
