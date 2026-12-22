<?php

namespace App\Filament\Resources\MaterialDistributionResource\Pages;

use App\Filament\Resources\MaterialDistributionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMaterialDistributions extends ListRecords
{
    protected static string $resource = MaterialDistributionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Distribute Material'),
        ];
    }
}
