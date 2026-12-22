<?php

namespace App\Filament\Resources\FeeInvoiceResource\Pages;

use App\Filament\Resources\FeeInvoiceResource;
use App\Modules\Academic\Models\Batch;
use App\Modules\Fee\Services\FeeService;
use App\Modules\Platform\Models\Institute;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListFeeInvoices extends ListRecords
{
    protected static string $resource = FeeInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadDueList')
                ->label('Download Due List (PDF)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('warning')
                ->url(fn () => route('documents.due-list'))
                ->openUrlInNewTab(),
            Action::make('generateMonthly')
                ->label('Generate Monthly Fee Bills')
                ->icon('heroicon-o-calendar-days')
                ->color('success')
                ->schema([
                    TextInput::make('billing_month')->label('Month (YYYY-MM)')->required()
                        ->default(now()->format('Y-m'))->placeholder('2027-01'),
                    Select::make('batch_id')->label('Batch (leave empty for all batches)')
                        ->options(fn () => Batch::withoutGlobalScopes()->when(\App\Support\TenantContext::resolveId(), fn ($q, $id) => $q->where('institute_id', $id))->pluck('name', 'id')),
                    TextInput::make('due_day')->label('Due Day (date of month)')->numeric()->default(10)->minValue(1)->maxValue(28),
                ])
                ->action(function (array $data) {
                    try {
                        $institute = Institute::findOrFail(\App\Support\TenantContext::resolveId());
                        $batch = ! empty($data['batch_id']) ? Batch::withoutGlobalScopes()->find($data['batch_id']) : null;
                        $result = app(FeeService::class)->generateMonthlyInvoices(
                            $institute, $data['billing_month'], $batch, (int) ($data['due_day'] ?? 10),
                        );
                        Notification::make()
                            ->title("Bills for {$data['billing_month']}: {$result['created']} created, {$result['skipped']} skipped")
                            ->body($result['warnings'] ? implode("\n", array_slice($result['warnings'], 0, 5)) : 'Students who already had a bill were not duplicated.')
                            ->success()->send();
                    } catch (\DomainException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),
            CreateAction::make()->label('New Bill'),
        ];
    }
}
