<?php

namespace App\Models\Concerns;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Global scope pemisah data per PT. Model memilih caranya lewat konstanta TENANT_VIA:
 *  employer          kolom employer_id wajib cocok
 *  employer_or_null  employer_id cocok atau kosong (dipakai bersama semua PT)
 *  person            personelnya harus terlihat
 *  person_or_null    personelnya terlihat atau tidak terkait personel
 *  department_or_null departemennya terlihat atau kosong
 *  department        departemennya harus terlihat
 *  subject           objek persetujuan (kontrak, payroll, dst.) harus terlihat
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('pt', function (Builder $q) {
            $ids = Tenant::ids();
            if ($ids === null) {
                return;
            }
            $m = $q->getModel();
            $col = fn ($c) => $m->getTable().'.'.$c;
            match (static::TENANT_VIA) {
                'employer' => $q->whereIn($col('employer_id'), $ids),
                'employer_or_null' => $q->where(fn ($w) => $w->whereIn($col('employer_id'), $ids)->orWhereNull($col('employer_id'))),
                'person' => $q->whereHas('person'),
                'person_or_null' => $q->where(fn ($w) => $w->whereNull($col('person_id'))->orWhereHas('person')),
                'department' => $q->whereHas('department'),
                'department_or_null' => $q->where(fn ($w) => $w->whereNull($col('department_id'))->orWhereHas('department')),
                'subject' => $q->whereHasMorph('subject', static::TENANT_SUBJECTS),
            };
        });
    }
}
