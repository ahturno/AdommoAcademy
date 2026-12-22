<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Academic\Models\Batch;
use App\Modules\Materials\Models\Material;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
class AssignMaterialToBatchPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';
    protected static string|\UnitEnum|null $navigationGroup = 'Materials';
    protected static ?int $navigationSort = 20;
    protected static ?string $navigationLabel = 'Assign Material To Batch';
    protected static ?string $title = 'Assign Material To Batch';
    protected static ?string $slug = 'assign-material-to-batch';
    public string $submitLabel = 'Save Assignment';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Select::make('material_id')->label('Material')->required()->searchable()
            ->options(fn () => Material::withoutGlobalScopes()
                ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
                ->orderBy('name')->pluck('name','id')->all()),
        CheckboxList::make('batch_ids')->label('Batches')->columns(2)->options(fn () => $this->batchOptions()),
    ]); }
    public function submit(): void {
        $data = $this->form->getState();
        $material = Material::withoutGlobalScopes()->find($data['material_id'] ?? null);
        if (! $material) { $this->fail('Select a material first.'); return; }
        DB::table('material_batches')->where('material_id',$material->id)->delete();
        foreach ($data['batch_ids'] ?? [] as $batchId) {
            DB::table('material_batches')->insert(['institute_id'=>$material->institute_id,'material_id'=>$material->id,'batch_id'=>$batchId,'created_at'=>now(),'updated_at'=>now()]);
        }
        $this->ok('Material assigned to '.count($data['batch_ids'] ?? []).' batch(es).');
    }
    public function tableData(): ?array {
        $rows = DB::table('material_batches')
            ->join('materials','materials.id','=','material_batches.material_id')
            ->join('batches','batches.id','=','material_batches.batch_id')
            ->when($this->instituteId(), fn ($q) => $q->where('material_batches.institute_id',$this->instituteId()))
            ->select('materials.name as material','batches.name as batch')->get()
            ->map(fn ($r) => [$r->material, $r->batch])->all();
        return ['headers'=>['Material','Batch'],'rows'=>$rows];
    }
}
