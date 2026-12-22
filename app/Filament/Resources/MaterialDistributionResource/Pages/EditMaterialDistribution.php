<?php

namespace App\Filament\Resources\MaterialDistributionResource\Pages;

use App\Filament\Resources\MaterialDistributionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMaterialDistribution extends EditRecord
{
    protected static string $resource = MaterialDistributionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Delete'),
        ];
    }
}
