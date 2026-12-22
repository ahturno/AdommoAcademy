<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Platform\Models\ActivityLog;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class BatchTransferPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';
    protected static string|\UnitEnum|null $navigationGroup = 'Student Details';
    protected static ?int $navigationSort = 4;
    protected static ?string $navigationLabel = 'Batch Transfer';
    protected static ?string $title = 'Batch Transfer';
    protected static ?string $slug = 'batch-transfer';
    public string $submitLabel = 'Transfer Student';
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Select::make('student_id')->label('Student')->required()->searchable()->options(fn () => $this->studentOptions(true)),
            Select::make('batch_id')->label('New Batch')->required()->searchable()->options(fn () => $this->batchOptions()),
            TextInput::make('reason')->label('Transfer Reason')->maxLength(200),
        ]);
    }
    public function submit(): void {
        $data = $this->form->getState();
        $student = Student::withoutGlobalScopes()->find($data['student_id'] ?? null);
        $batch = Batch::withoutGlobalScopes()->find($data['batch_id'] ?? null);
        if (! $student || ! $batch) { $this->fail('Select student and new batch.'); return; }
        try {
            $result = app(AdmissionService::class)->transferBatch($student, $batch, $data['reason'] ?? null);
            ActivityLog::record($student->institute_id, 'Batch Transfer', $student->name_en.' -> '.$batch->name);
            $this->ok($student->name_en.' transferred to '.$batch->name.'.'
                .($result['warnings'] ? ' '.implode(' ', $result['warnings']) : ''));
            $this->form->fill([]);
        } catch (\Throwable $e) { $this->fail($e->getMessage()); }
    }
}
