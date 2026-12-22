<?php

namespace App\Filament\Resources\FeeInvoiceResource\Pages;

use App\Filament\Resources\FeeInvoiceResource;
use App\Modules\Admission\Models\Student;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Services\FeeService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFeeInvoice extends CreateRecord
{
    protected static string $resource = FeeInvoiceResource::class;

    /** Invoices always go through FeeService — item/discount calculation in one place */
    protected function handleRecordCreation(array $data): Model
    {
        $student = Student::withoutGlobalScopes()->findOrFail($data['student_id']);

        return app(FeeService::class)->createInvoice($student, [[
            'fee_category_id' => $data['fee_category_id'],
            'amount' => (float) $data['amount'],
            'discount_amount' => (float) ($data['discount_amount'] ?? 0),
        ]], [
            'billing_month' => $data['billing_month'] ?: null,
            'due_date' => $data['due_date'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }
}
