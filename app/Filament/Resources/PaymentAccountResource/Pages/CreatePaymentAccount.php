<?php

namespace App\Filament\Resources\PaymentAccountResource\Pages;

use App\Filament\Resources\PaymentAccountResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePaymentAccount extends CreateRecord
{
    protected static string $resource = PaymentAccountResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['current_balance'] = $data['opening_balance'] ?? 0;

        return $data;
    }
}
