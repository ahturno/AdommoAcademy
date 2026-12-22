<?php

namespace App\Filament\Resources\ExpenseRecordResource\Pages;

use App\Filament\Resources\ExpenseRecordResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditExpenseRecord extends EditRecord
{
    protected static string $resource = ExpenseRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Delete'),
        ];
    }
}
