<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Platform\Models\ActivityLog;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
class ActivityLogsPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';
    protected static string|\UnitEnum|null $navigationGroup = 'General Settings';
    protected static ?int $navigationSort = 31;
    protected static ?string $navigationLabel = 'Activity Logs';
    protected static ?string $title = 'Activity Logs';
    protected static ?string $slug = 'activity-logs';
    public string $submitLabel = 'Refresh';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Placeholder::make('note')->label('Recent activity')->content('Latest actions in your institute are listed below.')]); }
    public function submit(): void { $this->resultText = 'Activity logs refreshed.'; }
    public function tableData(): ?array {
        $rows = ActivityLog::query()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->latest('id')->limit(100)->get()
            ->map(fn ($l) => [$l->created_at?->format('d/m/Y h:i A') ?? '-', $l->action, $l->description ?? '-'])->all();
        return ['headers'=>['Time','Action','Details'],'rows'=>$rows];
    }
}
