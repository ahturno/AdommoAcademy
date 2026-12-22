<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Materials\Models\MaterialDistribution;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Schema;
class MaterialsDistributedReportPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';
    protected static string|\UnitEnum|null $navigationGroup = 'Materials';
    protected static ?int $navigationSort = 40;
    protected static ?string $navigationLabel = 'Materials Distributed Report';
    protected static ?string $title = 'Materials Distributed Report';
    protected static ?string $slug = 'materials-distributed-report';
    public string $submitLabel = 'Show Report';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        DatePicker::make('from')->label('From Date'),
        DatePicker::make('to')->label('To Date'),
    ]); }
    private function distributions() {
        return MaterialDistribution::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->when($this->data['from'] ?? null, fn ($q, $v) => $q->whereDate('distributed_on', '>=', $v))
            ->when($this->data['to'] ?? null, fn ($q, $v) => $q->whereDate('distributed_on', '<=', $v))
            ->with(['material'=>fn($q)=>$q->withoutGlobalScopes(),'student'=>fn($q)=>$q->withoutGlobalScopes()])
            ->orderByDesc('distributed_on')->orderByDesc('id')->get();
    }
    public function submit(): void {
        $rows = $this->distributions();
        $total = $rows->sum(fn ($d) => (float) $d->quantity * (float) $d->unit_price);
        $this->ok('Total '.$rows->count().' distribution(s), '.$rows->sum('quantity').' item(s), value Tk '.number_format($total, 2).'.');
    }
    public function tableData(): ?array {
        $rows = $this->distributions()->map(fn ($d) => [
            $d->distributed_on?->format('d/m/Y') ?? '-', $d->material?->name ?? '-',
            $d->student?->name_en ?? '-', (string) $d->quantity,
            'Tk '.number_format((float) $d->unit_price, 2),
            'Tk '.number_format((float) $d->quantity * (float) $d->unit_price, 2)])->all();
        return ['headers'=>['Date','Material','Student','Qty','Unit Price','Total'],'rows'=>$rows];
    }
}
