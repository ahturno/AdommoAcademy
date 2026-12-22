<?php

namespace App\Http\Controllers;

use App\Enums\FeeInvoiceStatus;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\FeePayment;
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

    public function admissionForm(Request $request): Response
    {
        $institute = $this->institute($request);

        return Pdf::loadView('documents.admission-form', ['institute' => $institute])
            ->setPaper('a4')
            ->download('admission-form.pdf');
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

        return Pdf::loadView('documents.fee-receipt', [
            'institute' => $institute,
            'payment' => $record,
            'dueAfter' => $dueAfter,
        ])->setPaper('a4')->download('fee-receipt-'.$record->receipt_number.'.pdf');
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

        return Pdf::loadView('documents.due-list', [
            'institute' => $institute,
            'invoices' => $invoices,
            'totalDue' => (float) $invoices->sum('due_amount'),
        ])->setPaper('a4', 'landscape')->download('due-list-'.now()->format('Y-m-d').'.pdf');
    }
}
