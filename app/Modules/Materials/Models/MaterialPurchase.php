<?php
namespace App\Modules\Materials\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class MaterialPurchase extends Model { use BelongsToInstitute;
    protected $fillable=['institute_id','material_id','quantity','unit_price','purchased_on','supplier'];
    protected function casts(): array { return ['purchased_on'=>'date','unit_price'=>'decimal:2']; }
    public function material(): BelongsTo { return $this->belongsTo(Material::class); } }
