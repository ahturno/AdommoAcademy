<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Services\AdmissionService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
class BulkAdmissionPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static string|\UnitEnum|null $navigationGroup = 'Admission Management';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Bulk Admission';
    protected static ?string $title = 'Bulk Admission';
    protected static ?string $slug = 'bulk-admission';
    public string $submitLabel = 'Import Students';
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Select::make('batch_id')->label('Batch')->required()->searchable()->options(fn () => $this->batchOptions()),
            Textarea::make('rows')->label('Students (one per line: Name, Phone, Guardian Name, Guardian Phone)')
                ->required()->rows(10)
                ->helperText('Example: Rahim Uddin, 01700000000, Karim Uddin, 01800000000'),
        ]);
    }
    public function submit(): void {
        $data = $this->form->getState();
        $institute = $this->institute(); $batch = Batch::withoutGlobalScopes()->find($data['batch_id'] ?? null);
        if (! $institute || ! $batch) { $this->fail('Please select a batch first.'); return; }
        $done = 0; $errors = [];
        foreach (preg_split('/\r\n|\r|\n/', trim($data['rows'] ?? '')) as $line) {
            if (trim($line) === '') continue;
            $parts = array_map('trim', str_getcsv($line));
            if (empty($parts[0])) { $errors[] = $line; continue; }
            try {
                app(AdmissionService::class)->admit($institute, $batch,
                    ['name_en' => $parts[0], 'phone' => $parts[1] ?? null],
                    ['name' => $parts[2] ?? null, 'phone' => $parts[3] ?? null]);
                $done++;
            } catch (\Throwable $e) { $errors[] = $parts[0].': '.$e->getMessage(); }
        }
        $this->ok("Bulk admission done: {$done} student(s) added.".($errors ? ' Errors: '.implode('; ', $errors) : ''));
    }
}
