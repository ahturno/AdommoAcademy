<?php

namespace App\Filament\Resources\IncomeRecordResource\Pages;

use App\Filament\Resources\IncomeRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListIncomeRecords extends ListRecords
{
    protected static string $resource = IncomeRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Income'),
        ];
    }
}
