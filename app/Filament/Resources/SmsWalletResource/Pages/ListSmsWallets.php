<?php

namespace App\Filament\Resources\SmsWalletResource\Pages;

use App\Filament\Resources\SmsWalletResource;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Services\SmsService;
use App\Support\TenantContext;
use Filament\Resources\Pages\ListRecords;

class ListSmsWallets extends ListRecords
{
    protected static string $resource = SmsWalletResource::class;

    /** The buyer's wallet always exists: create it on first visit. */
    public function mount(): void
    {
        parent::mount();
        $id = TenantContext::resolveId();
        if ($id && $institute = Institute::find($id)) {
            app(SmsService::class)->ensureWallet($institute);
        }
    }
}
