<?php
namespace App\Filament\Resources\NoticeResource\Pages;
use App\Filament\Resources\NoticeResource;
use App\Filament\Resources\NoticeResource\Pages\Concerns\DispatchesNoticeSms;
use Filament\Resources\Pages\EditRecord;
class EditNotice extends EditRecord {
    use DispatchesNoticeSms;
    protected static string $resource = NoticeResource::class;
    protected function afterSave(): void { $this->dispatchNoticeSms(); }
}
