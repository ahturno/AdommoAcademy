<?php
namespace App\Filament\Resources\CombineResultResource\Pages;
use App\Filament\Resources\CombineResultResource;
use App\Modules\Exam\Services\CombineResultService;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
class ViewCombineResult extends ViewRecord {
    protected static string $resource = CombineResultResource::class;
    protected string $view = 'filament.resources.combine-result.view';
    public function getTitle(): string { return 'Combine Result Merit'; }
    protected function getHeaderActions(): array { return [EditAction::make()->label('Edit')]; }
    protected function getViewData(): array
    {
        return ['merit' => app(CombineResultService::class)->merit($this->record)];
    }
}
