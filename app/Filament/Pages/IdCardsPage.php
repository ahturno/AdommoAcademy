<?php
namespace App\Filament\Pages;
use App\Modules\Admission\Models\Student;
use App\Support\TenantContext;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

/** Printable student ID cards for the current tenant. */
class IdCardsPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';
    protected static string|\UnitEnum|null $navigationGroup = 'ID Cards';
    protected static ?int $navigationSort = 46;
    protected static ?string $navigationLabel = 'Student ID Cards';
    protected static ?string $title = 'Student ID Cards';
    protected static ?string $slug = 'id-cards';
    protected string $view = 'filament.pages.id-cards';

    /** @return Collection<int, array<string, mixed>> */
    public function cards(): Collection
    {
        $instituteId = TenantContext::id() ?? auth()->user()?->institute_id;

        return Student::withoutGlobalScopes()
            ->when($instituteId, fn ($q) => $q->where('institute_id', $instituteId))
            ->where('status', 'active')
            ->with([
                'enrollments' => fn ($q) => $q->withoutGlobalScopes()->where('status', 'active')
                    ->with(['batch' => fn ($b) => $b->withoutGlobalScopes()
                        ->with(['academicClass' => fn ($c) => $c->withoutGlobalScopes()])]),
                'guardians' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->orderBy('name_en')->get()
            ->map(function (Student $student) {
                $batch = $student->enrollments->first()?->batch;
                return [
                    'name' => $student->name_en,
                    'code' => $student->student_code,
                    'class' => $batch?->academicClass?->name,
                    'batch' => $batch?->name,
                    'guardian_phone' => ($student->guardians->firstWhere('pivot.is_primary', true) ?? $student->guardians->first())?->phone,
                    'qr' => 'QR: '.$student->student_code,
                ];
            });
    }

    protected function getViewData(): array
    {
        return ['cards' => $this->cards()];
    }
}
