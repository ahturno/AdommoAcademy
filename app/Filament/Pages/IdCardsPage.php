<?php

namespace App\Filament\Pages;

use App\Enums\BloodGroup;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Models\Student;
use App\Support\TenantContext;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;

/** Printable student ID cards for the current tenant, optionally one batch. */
class IdCardsPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|\UnitEnum|null $navigationGroup = 'ID Cards';

    protected static ?int $navigationSort = 46;

    protected static ?string $navigationLabel = 'Student ID Cards';

    protected static ?string $title = 'Student ID Cards';

    protected static ?string $slug = 'id-cards';

    protected string $view = 'filament.pages.id-cards';

    /** Selected batch filter (null = all batches), kept in the URL. */
    #[Url(as: 'batch_id')]
    public ?int $batchId = null;

    public function mount(): void
    {
        // Ignore a batch id that does not belong to the current tenant.
        if ($this->batchId && ! $this->tenantBatch($this->batchId)) {
            $this->batchId = null;
        }
    }

    private function tenantBatch(?int $batchId): ?Batch
    {
        if (! $batchId) {
            return null;
        }

        return Batch::withoutGlobalScopes()
            ->where('institute_id', TenantContext::resolveId() ?? 0)
            ->find($batchId);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('filterByBatch')
                ->label($this->batchId ? 'Batch: '.($this->tenantBatch($this->batchId)?->name ?? '—') : 'Filter by Batch')
                ->icon('heroicon-o-funnel')
                ->schema([
                    Select::make('batch_id')->label('Batch (empty = all batches)')
                        ->options(fn () => Batch::withoutGlobalScopes()
                            ->where('institute_id', TenantContext::resolveId() ?? 0)
                            ->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->default($this->batchId),
                ])
                ->action(function (array $data) {
                    $batchId = ! empty($data['batch_id']) ? (int) $data['batch_id'] : null;
                    $this->batchId = $batchId && $this->tenantBatch($batchId) ? $batchId : null;
                }),
            Action::make('printCards')
                ->label('Print ID Cards')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->extraAttributes(['onclick' => 'window.print()'])
                ->action(fn () => null),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function cards(): Collection
    {
        $instituteId = TenantContext::resolveId();
        if (! $instituteId) {
            return collect();
        }
        $batchId = $this->batchId && $this->tenantBatch($this->batchId) ? $this->batchId : null;

        return Student::withoutGlobalScopes()
            ->where('institute_id', $instituteId)
            ->where('status', 'active')
            ->when($batchId, fn ($query) => $query->whereHas('enrollments',
                fn ($enrollment) => $enrollment->withoutGlobalScopes()
                    ->where('institute_id', $instituteId)
                    ->where('batch_id', $batchId)->where('status', 'active')))
            ->with([
                'enrollments' => fn ($q) => $q->withoutGlobalScopes()
                    ->where('institute_id', $instituteId)->where('status', 'active')
                    ->when($batchId, fn ($q2) => $q2->where('batch_id', $batchId))
                    ->with(['batch' => fn ($b) => $b->withoutGlobalScopes()
                        ->with(['academicClass' => fn ($c) => $c->withoutGlobalScopes()])]),
                'guardians' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->orderBy('name_en')->get()
            ->map(function (Student $student) {
                $batch = $student->enrollments->first()?->batch;
                $guardian = $student->guardians->firstWhere('pivot.is_primary', true)
                    ?? $student->guardians->first();
                $bloodGroup = $student->blood_group instanceof BloodGroup
                    ? $student->blood_group->label()
                    : ($student->blood_group
                        ? (BloodGroup::tryFrom((string) $student->blood_group)?->label() ?? $student->blood_group)
                        : null);

                return [
                    'name' => $student->name_en,
                    'name_bn' => $student->name_bn,
                    'code' => $student->student_code,
                    'class' => $batch?->academicClass?->name,
                    'batch' => $batch?->name,
                    // Photo URL when uploaded; null = show a placeholder box.
                    'photo' => $student->photo_path
                        ? Storage::disk('public')->url($student->photo_path)
                        : null,
                    'photo_placeholder' => $student->photo_path ? null : 'Photo',
                    'blood_group' => $bloodGroup,
                    'guardian_name' => $guardian?->name,
                    'guardian_phone' => $guardian?->phone,
                    'qr' => 'QR: '.$student->student_code,
                ];
            });
    }

    protected function getViewData(): array
    {
        return [
            'cards' => $this->cards(),
            'selectedBatch' => $this->tenantBatch($this->batchId),
        ];
    }
}
