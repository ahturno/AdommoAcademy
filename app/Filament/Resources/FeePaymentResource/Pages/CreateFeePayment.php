<?php

namespace App\Filament\Resources\FeePaymentResource\Pages;

use App\Enums\PaymentMethod;
use App\Filament\Resources\FeePaymentResource;
use App\Modules\Admission\Models\Student;
use App\Modules\Fee\Models\PaymentAccount;
use App\Modules\Fee\Services\FeeService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFeePayment extends CreateRecord
{
    protected static string $resource = FeePaymentResource::class;

    /** Payments always go through FeeService — allocation/ledger/receipt in one place */
    protected function handleRecordCreation(array $data): Model
    {
        $student = Student::withoutGlobalScopes()->findOrFail($data['student_id']);
        $account = PaymentAccount::withoutGlobalScopes()->findOrFail($data['payment_account_id']);

        $result = app(FeeService::class)->receivePayment(
            $student, (float) $data['amount'], $account, PaymentMethod::from($data['method']),
            [
                'paid_on' => $data['paid_on'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'received_by' => auth()->id(),
                'notes' => $data['notes'] ?? null,
                'send_sms' => (bool) ($data['send_sms'] ?? true),
            ],
        );

        if ($result['warnings']) {
            Notification::make()->title(implode(' ', $result['warnings']))->warning()->send();
        }

        return $result['payment'];
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Fee received — receipt no. '.$this->record->receipt_number;
    }
}
