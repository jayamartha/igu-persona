<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use App\Support\Persona;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person_or_null';

    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['retain_until' => 'date', 'expires_on' => 'date', 'legal_hold' => 'boolean', 'released_to_owner' => 'boolean'];

    public function documentable() { return $this->morphTo(); }
    public function person() { return $this->belongsTo(Person::class); }
    public function versions() { return $this->hasMany(DocumentVersion::class)->orderByDesc('version_no'); }
    public function latestVersion() { return $this->hasOne(DocumentVersion::class)->latestOfMany('version_no'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function getCategoryLabelAttribute(): string { return Persona::label('doc_categories', $this->category); }

    /** Otorisasi per berkas (dicek ulang setiap akses, termasuk tautan lama). */
    public function canBeReadBy(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }
        if ($user->role === 'personel') {
            return $this->person_id && $this->person_id === $user->person_id && $this->released_to_owner;
        }
        if ($this->documentable_type === Regulation::class) {
            return $user->canDo('peraturan.lihat');
        }
        if ($this->documentable_type === Payment::class) {
            return in_array($user->role, ['finance', 'hr', 'owner'], true);
        }
        if ($user->role === 'hod') {
            // HOD: dokumen non-kontrak berklasifikasi internal/umum untuk personel departemennya
            return $this->person && $this->person->department_id === $user->department_id
                && in_array($this->classification, ['umum', 'internal'], true)
                && ! in_array($this->documentable_type, [Contract::class, Amendment::class], true);
        }
        if ($user->role === 'finance') {
            return in_array($this->category, ['rekening', 'npwp', 'bpjs', 'bukti_bayar'], true);
        }

        return $user->canDo('berkas.baca');
    }
}
