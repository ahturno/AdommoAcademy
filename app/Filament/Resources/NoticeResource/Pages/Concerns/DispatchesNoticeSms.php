<?php

namespace App\Filament\Resources\NoticeResource\Pages\Concerns;

use App\Modules\Platform\Services\NoticeService;
use Filament\Notifications\Notification;

/** After create/save: queue notice SMS once, report the outcome. */
trait DispatchesNoticeSms
{
    protected function dispatchNoticeSms(): void
    {
        $result = app(NoticeService::class)->dispatchSms($this->record);

        if ($result['queued'] > 0) {
            Notification::make()
                ->title("Notice SMS queued for {$result['queued']} recipient(s)")
                ->body('Log mode: messages are queued and will send when the SMS gateway is connected.')
                ->success()->send();
        }
        foreach ($result['warnings'] as $warning) {
            Notification::make()->title('Notice SMS')->body($warning)->warning()->send();
        }
    }
}
