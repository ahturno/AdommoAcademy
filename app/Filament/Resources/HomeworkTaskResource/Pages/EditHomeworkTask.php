<?php

namespace App\Filament\Resources\HomeworkTaskResource\Pages;

use App\Filament\Resources\HomeworkTaskResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHomeworkTask extends EditRecord
{
    protected static string $resource = HomeworkTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Delete'),
        ];
    }
}
