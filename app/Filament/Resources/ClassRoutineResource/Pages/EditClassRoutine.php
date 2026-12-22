<?php

namespace App\Filament\Resources\ClassRoutineResource\Pages;

use App\Filament\Resources\ClassRoutineResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditClassRoutine extends EditRecord
{
    protected static string $resource = ClassRoutineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Delete'),
        ];
    }
}
