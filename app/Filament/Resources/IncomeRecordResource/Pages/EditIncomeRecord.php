<?php

namespace App\Filament\Resources\IncomeRecordResource\Pages;

use App\Filament\Resources\IncomeRecordResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditIncomeRecord extends EditRecord
{
    protected static string $resource = IncomeRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Delete'),
        ];
    }
}
