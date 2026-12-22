<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Materials\Models\Material;
use App\Modules\Materials\Models\MaterialPurchase;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class MaterialPurchasePage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';
    protected static string|\UnitEnum|null $navigationGroup = 'Materials';
    protected static ?int $navigationSort = 21;
    protected static ?string $navigationLabel = 'Material Purchase History';
    protected static ?string $title = 'Material Purchase History';
    protected static ?string $slug = 'material-purchase-history';
    public string $submitLabel = 'Add Purchase';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Select::make('material_id')->label('Material')->required()->searchable()
            ->options(fn () => Material::withoutGlobalScopes()
                ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
                ->orderBy('name')->pluck('name','id')->all()),
        TextInput::make('quantity')->label('Quantity')->numeric()->required()->minValue(1),
        TextInput::make('unit_price')->label('Unit Price')->numeric()->prefix('Tk '),
        DatePicker::make('purchased_on')->label('Purchase Date')->default(now()),
        TextInput::make('supplier')->label('Supplier')->maxLength(150),
    ]); }
    public function submit(): void {
        $data = $this->form->getState();
        $material = Material::withoutGlobalScopes()->find($data['material_id'] ?? null);
        if (! $material) { $this->fail('Select a material first.'); return; }
        MaterialPurchase::create(['institute_id'=>$material->institute_id,'material_id'=>$material->id,
            'quantity'=>(int)$data['quantity'],'unit_price'=>$data['unit_price'] ?? 0,
            'purchased_on'=>$data['purchased_on'] ?? now()->toDateString(),'supplier'=>$data['supplier'] ?? null]);
        $material->increment('stock', (int)$data['quantity']);
        $this->ok('Purchase added. Stock of '.$material->name.' increased.');
        $this->form->fill([]);
    }
    public function tableData(): ?array {
        $rows = MaterialPurchase::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->with(['material'=>fn($q)=>$q->withoutGlobalScopes()])->orderByDesc('id')->get()
            ->map(fn ($p) => [(string)$p->purchased_on, $p->material?->name ?? '-', (string)$p->quantity,
                'Tk '.number_format((float)$p->unit_price,2), $p->supplier ?? '-'])->all();
        return ['headers'=>['Date','Material','Quantity','Unit Price','Supplier'],'rows'=>$rows];
    }
}
