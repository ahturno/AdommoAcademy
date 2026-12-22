<?php

namespace App\Filament\Resources\SmsWalletTransactionResource\Pages;

use App\Filament\Resources\SmsWalletTransactionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSmsWalletTransactions extends ListRecords
{
    protected static string $resource = SmsWalletTransactionResource::class;

}
