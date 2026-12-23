<?php
namespace App\Filament\Resources\NoticeResource\Pages;
use App\Filament\Resources\NoticeResource;
use App\Filament\Resources\NoticeResource\Pages\Concerns\DispatchesNoticeSms;
use Filament\Resources\Pages\CreateRecord;
class CreateNotice extends CreateRecord {
    use DispatchesNoticeSms;
    protected static string $resource = NoticeResource::class;
    protected function afterCreate(): void { $this->dispatchNoticeSms(); }
}
