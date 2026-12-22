<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
class BlankAdmissionFormPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static string|\UnitEnum|null $navigationGroup = 'Admission Management';
    protected static ?int $navigationSort = 5;
    protected static ?string $navigationLabel = 'Blank Admission Form';
    protected static ?string $title = 'Blank Admission Form';
    protected static ?string $slug = 'blank-admission-form';
    public string $submitLabel = 'Print Form';
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Placeholder::make('note')->label('Printable blank admission form')
                ->content('Use the Print Form button, then print this page (Ctrl+P) and fill it by hand.'),
        ]);
    }
    public function submit(): void { $this->resultText = 'Press Ctrl+P to print the blank admission form below.'; }
    public function tableData(): ?array {
        $fields = ['Student Name (English)','Student Name (Bengali)','Class','Batch','Date of Birth','Gender','Blood Group','Student Phone','WhatsApp Number','Previous School','Present Address','Guardian Name','Guardian Phone','Monthly Fee','Admission Date','Signature'];
        return ['headers' => ['Field','Write here'], 'rows' => array_map(fn ($f) => [$f, '______________________________'], $fields)];
    }
}
