<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\Batch;
use App\Modules\Fee\Services\FeeService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class BulkStudentFeesPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';
    protected static ?int $navigationSort = 8;
    protected static ?string $navigationLabel = 'Bulk Student Fees';
    protected static ?string $title = 'Bulk Student Fees';
    protected static ?string $slug = 'bulk-student-fees';
    public string $submitLabel = 'Generate Fees';
    protected function defaults(): array { return ['month' => now()->format('Y-m')]; }
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        TextInput::make('month')->label('Billing Month (YYYY-MM)')->required(),
        Select::make('batch_id')->label('Batch (empty = all batches)')->searchable()->options(fn () => $this->batchOptions()),
    ]); }
    public function submit(): void {
        $data = $this->form->getState(); $institute = $this->institute();
        if (! $institute) { $this->fail('No institute found.'); return; }
        $batch = !empty($data['batch_id']) ? Batch::withoutGlobalScopes()->find($data['batch_id']) : null;
        try {
            $r = app(FeeService::class)->generateMonthlyInvoices($institute, $data['month'], $batch);
            $this->ok('Fee generation done for '.$data['month'].': '.$r['created'].' invoice(s) created, '.$r['skipped'].' skipped.');
        } catch (\Throwable $e) { $this->fail($e->getMessage()); }
    }
}
