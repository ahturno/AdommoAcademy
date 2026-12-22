<?php

namespace App\Filament\Resources\FeeCategoryResource\Pages;

use App\Filament\Resources\FeeCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFeeCategories extends ListRecords
{
    protected static string $resource = FeeCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('নতুন যোগ করুন'),
        ];
    }

}
