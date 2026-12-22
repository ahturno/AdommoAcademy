<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Fee\Models\FeePayment;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
class TransactionTrashPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-trash';
    protected static string|\UnitEnum|null $navigationGroup = 'Fee Collection';
    protected static ?int $navigationSort = 10;
    protected static ?string $navigationLabel = 'Transaction Trash';
    protected static ?string $title = 'Transaction Trash';
    protected static ?string $slug = 'transaction-trash';
    public string $submitLabel = 'Restore Payment';
    private function trashedQuery() {
        return FeePayment::withoutGlobalScopes()->onlyTrashed()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()));
    }
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Placeholder::make('note')->label('Deleted / cancelled transactions')->content('Cancelled payments stay here for audit. Select one to restore.'),
        Select::make('payment_id')->label('Trashed Payment')->searchable()
            ->options(fn () => $this->trashedQuery()->with(['student'=>fn($q)=>$q->withoutGlobalScopes()])->get()
                ->mapWithKeys(fn ($p) => [$p->id => ($p->student?->name_en ?? '-').' — Tk '.$p->amount.' ('.$p->receipt_number.')'])->all()),
    ]); }
    public function submit(): void {
        $id = $this->form->getState()['payment_id'] ?? null;
        $payment = $id ? $this->trashedQuery()->find($id) : null;
        if (! $payment) { $this->fail('Select a trashed payment to restore.'); return; }
        $payment->restore();
        $this->ok('Payment restored: '.$payment->receipt_number);
    }
    public function tableData(): ?array {
        $rows = $this->trashedQuery()->with(['student'=>fn($q)=>$q->withoutGlobalScopes()])->orderByDesc('deleted_at')->get()
            ->map(fn ($p) => [$p->receipt_number ?? '-', $p->student?->name_en ?? '-', 'Tk '.number_format((float)$p->amount,2),
                $p->status?->label() ?? (string)$p->status, $p->cancellation_reason ?? '-'])->all();
        return ['headers'=>['Receipt','Student','Amount','Status','Reason'],'rows'=>$rows];
    }
}
