<?php

namespace App\Filament\Pages;

use App\Modules\Academic\Models\Batch;
use App\Modules\Routine\Models\ClassRoutine;
use App\Support\TenantContext;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

/**
 * Weekly routine grid (days x time slots) for one batch, read-only.
 * Tenant-scoped: batch list and routine rows only from the current institute.
 */
class RoutineGridPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';

    protected static string|\UnitEnum|null $navigationGroup = 'Class Routine';

    protected static ?int $navigationSort = 11;

    protected static ?string $navigationLabel = 'Routine Grid';

    protected static ?string $title = 'Routine Grid';

    protected static ?string $slug = 'routine-grid';

    protected string $view = 'filament.pages.routine-grid';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('batch_id')->label('Batch')->live()->searchable()
                    ->options(fn () => Batch::withoutGlobalScopes()
                        ->when(TenantContext::resolveId(), fn ($q, $id) => $q->where('institute_id', $id))
                        ->orderBy('name')->pluck('name', 'id'))
                    ->placeholder('Select a batch to see its weekly routine'),
            ]);
    }

    /**
     * @return array{
     *     days: array<string, string>,
     *     slots: list<string>,
     *     cells: array<string, array<string, list<string>>>,
     *     batchName: ?string,
     * }|null
     */
    public function grid(): ?array
    {
        $batchId = $this->data['batch_id'] ?? null;
        if (! $batchId) {
            return null;
        }

        $batch = Batch::withoutGlobalScopes()
            ->when(TenantContext::resolveId(), fn ($q, $id) => $q->where('institute_id', $id))
            ->find($batchId);
        if (! $batch) {
            return null;
        }

        $routines = ClassRoutine::withoutGlobalScopes()
            ->where('institute_id', $batch->institute_id)
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->with(['subject', 'teacher'])
            ->orderBy('start_time')
            ->get();

        $slots = $routines
            ->map(fn (ClassRoutine $r) => $this->slotLabel($r))
            ->unique()
            ->values()
            ->all();

        $cells = [];
        foreach ($routines as $routine) {
            $lines = [trim(($routine->subject?->name ?? 'Subject')
                .($routine->teacher?->name ? ' — '.$routine->teacher->name : '')
                .($routine->room ? ' (Room '.$routine->room.')' : ''))];
            $cells[$routine->day_of_week][$this->slotLabel($routine)] = array_merge(
                $cells[$routine->day_of_week][$this->slotLabel($routine)] ?? [],
                $lines,
            );
        }

        return [
            'days' => ClassRoutine::DAYS,
            'slots' => $slots,
            'cells' => $cells,
            'batchName' => $batch->name,
        ];
    }

    private function slotLabel(ClassRoutine $routine): string
    {
        $format = fn ($time) => $time ? Carbon::parse($time)->format('h:i A') : '';

        return trim($format($routine->start_time).' – '.$format($routine->end_time));
    }
}
