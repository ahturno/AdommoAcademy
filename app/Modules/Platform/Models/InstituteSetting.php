<?php
namespace App\Modules\Platform\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
class InstituteSetting extends Model {
    use BelongsToInstitute;
    protected $fillable = ['institute_id','key','value'];
    public static function getValue(int $instituteId, string $key, ?string $default = null): ?string {
        return static::withoutGlobalScopes()->where('institute_id',$instituteId)->where('key',$key)->value('value') ?? $default;
    }
    public static function setValue(int $instituteId, string $key, ?string $value): void {
        static::withoutGlobalScopes()->updateOrCreate(['institute_id'=>$instituteId,'key'=>$key],['value'=>$value]);
    }
    /** @return array<string,string> */
    public static function group(int $instituteId, string $prefix): array {
        return static::withoutGlobalScopes()->where('institute_id',$instituteId)
            ->where('key','like',$prefix.'.%')->pluck('value','key')
            ->mapWithKeys(fn ($v,$k) => [str_replace($prefix.'.','',$k) => $v])->all();
    }
    public static function saveGroup(int $instituteId, string $prefix, array $values): void {
        foreach ($values as $k=>$v) static::setValue($instituteId, $prefix.'.'.$k, is_bool($v) ? ($v?'1':'0') : (string)($v ?? ''));
    }
}
