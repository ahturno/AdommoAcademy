<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\AcademicGroup;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Subject;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
class AcademicOverviewPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';
    protected static string|\UnitEnum|null $navigationGroup = 'Academic Function';
    protected static ?int $navigationSort = 20;
    protected static ?string $navigationLabel = 'Academic Overview';
    protected static ?string $title = 'Academic Overview';
    protected static ?string $slug = 'academic-overview';
    public string $submitLabel = 'Refresh';
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Placeholder::make('note')->label('Academic structure at a glance')
                ->content('Classes, subjects, groups and batches of your institute.'),
        ]);
    }
    public function submit(): void { $this->resultText = 'Overview refreshed.'; }
    public function tableData(): ?array {
        $id = $this->instituteId();
        $count = fn ($model) => $model::withoutGlobalScopes()->when($id, fn ($q) => $q->where('institute_id',$id))->count();
        $names = fn ($model) => $model::withoutGlobalScopes()->when($id, fn ($q) => $q->where('institute_id',$id))->orderBy('name')->pluck('name')->implode(', ') ?: '-';
        return ['headers' => ['Item','Count','Names'], 'rows' => [
            ['Classes', (string) $count(AcademicClass::class), $names(AcademicClass::class)],
            ['Subjects', (string) $count(Subject::class), $names(Subject::class)],
            ['Groups', (string) $count(AcademicGroup::class), $names(AcademicGroup::class)],
            ['Batches', (string) $count(Batch::class), $names(Batch::class)],
        ]];
    }
}
