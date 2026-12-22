<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Services\AdmissionService;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
class ClassPromotionPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-trending-up';
    protected static string|\UnitEnum|null $navigationGroup = 'Student Details';
    protected static ?int $navigationSort = 6;
    protected static ?string $navigationLabel = 'Class Promotion';
    protected static ?string $title = 'Class Promotion';
    protected static ?string $slug = 'class-promotion';
    public string $submitLabel = 'Promote Students';
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Select::make('from_batch_id')->label('Current Batch')->required()->searchable()->options(fn () => $this->batchOptions()),
            Select::make('to_batch_id')->label('Promote To Batch')->required()->searchable()->options(fn () => $this->batchOptions()),
        ]);
    }
    public function submit(): void {
        $data = $this->form->getState();
        $from = Batch::withoutGlobalScopes()->find($data['from_batch_id'] ?? null);
        $to = Batch::withoutGlobalScopes()->find($data['to_batch_id'] ?? null);
        if (! $from || ! $to || $from->id === $to->id) { $this->fail('Select two different batches.'); return; }
        try {
            $r = app(AdmissionService::class)->promoteBatch($from, $to);
            $this->ok("Promotion done: {$r['moved']} student(s) moved from {$from->name} to {$to->name}.");
        } catch (\Throwable $e) { $this->fail($e->getMessage()); }
    }
}
