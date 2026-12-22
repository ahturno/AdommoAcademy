<?php

namespace App\Filament\Resources\AcademicGroupResource\Pages;

use App\Filament\Resources\AcademicGroupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAcademicGroup extends EditRecord
{
    protected static string $resource = AcademicGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Delete'),
        ];
    }
}
