<?php

namespace App\Models\Concerns;

use App\Modules\Platform\Models\Institute;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tenant isolation (ERD 2.4): context থাকলে সব query নিজের institute-এ
 * সীমাবদ্ধ, আর create-এর সময় institute_id স্বয়ংক্রিয় বসে।
 */
trait BelongsToInstitute
{
    protected static function bootBelongsToInstitute(): void
    {
        static::addGlobalScope('institute', function (Builder $query) {
            if ($instituteId = TenantContext::id()) {
                $query->where($query->getModel()->getTable().'.institute_id', $instituteId);
            }
        });

        static::creating(function ($model) {
            // No Institute select in any form: auto-assign from the
            // tenant context / logged-in user / first institute.
            if (empty($model->institute_id)) {
                $model->institute_id = TenantContext::resolveId();
            }
        });
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function scopeWithoutInstituteScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('institute');
    }
}
