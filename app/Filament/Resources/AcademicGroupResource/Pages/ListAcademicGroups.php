<?php

namespace App\Filament\Resources\AcademicGroupResource\Pages;

use App\Filament\Resources\AcademicGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAcademicGroups extends ListRecords
{
    protected static string $resource = AcademicGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Create Group'),
        ];
    }
}
