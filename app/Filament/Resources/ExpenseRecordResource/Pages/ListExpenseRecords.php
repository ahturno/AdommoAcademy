<?php

namespace App\Filament\Resources\ExpenseRecordResource\Pages;

use App\Filament\Resources\ExpenseRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExpenseRecords extends ListRecords
{
    protected static string $resource = ExpenseRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Create Expense'),
        ];
    }
}
