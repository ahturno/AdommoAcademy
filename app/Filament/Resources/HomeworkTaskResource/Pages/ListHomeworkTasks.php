<?php

namespace App\Filament\Resources\HomeworkTaskResource\Pages;

use App\Filament\Resources\HomeworkTaskResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHomeworkTasks extends ListRecords
{
    protected static string $resource = HomeworkTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add Homework / Class Task'),
        ];
    }
}
