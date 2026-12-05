<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use App\Support\Persona;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'employer';

    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'drafted_date' => 'date', 'signed_date' => 'date', 'effective_date' => 'date',
        'start_date' => 'date', 'end_date' => 'date', 'registration_due' => 'date',
        'has_probation_clause' => 'boolean',
    ];

    public function person() { return $this->belongsTo(Person::class); }
    public function employer() { return $this->belongsTo(Employer::class); }
    public function employment() { return $this->belongsTo(Employment::class); }
    public function department() { return $this->belongsTo(Department::class); }
    public function parent() { return $this->belongsTo(Contract::class, 'parent_contract_id'); }
    public function renewals() { return $this->hasMany(Contract::class, 'parent_contract_id'); }
    public function amendments() { return $this->hasMany(Amendment::class)->orderBy('effective_date'); }
    public function documents() { return $this->morphMany(Document::class, 'documentable'); }
    public function reminders() { return $this->hasMany(Reminder::class)->orderBy('due_on'); }
    public function obligations() { return $this->hasMany(Obligation::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); }
    public function approvals() { return $this->morphMany(ApprovalRequest::class, 'subject'); }
    public function findings() { return $this->morphMany(Finding::class, 'subject'); }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return match ($user->role) {
            'hod' => $q->whereRaw('1 = 0'), // HOD tanpa akses umum ke kontrak (matriks akses)
            'personel' => $q->where('person_id', $user->person_id ?? 0),
            default => $q,
        };
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNotIn('document_status', ['digantikan', 'dibatalkan', 'diarsipkan'])->whereNull('closure_status');
    }

    public function daysLeft(): ?int
    {
        return $this->end_date ? (int) Persona::today()->diffInDays($this->end_date, false) : null;
    }

    public function timeStatus(): string
    {
        if ($this->closure_status) {
            return 'selesai';
        }
        if (! $this->start_date) {
            return 'belum_lengkap';
        }
        $today = Persona::today();
        if ($this->start_date->gt($today)) {
            return 'belum_mulai';
        }
        if (! $this->end_date) {
            return $this->type === 'PKWTT' ? 'tanpa_akhir' : 'belum_lengkap';
        }
        $d = $this->daysLeft();
        if ($d < 0) {
            return 'terlewati';
        }

        return $d <= 30 ? 'mendekati_akhir' : 'dalam_periode';
    }

    public function getTimeStatusLabelAttribute(): string { return Persona::label('time_status', $this->timeStatus()); }

    public function signedDocument()
    {
        return $this->documents->firstWhere('category', 'naskah_ttd');
    }

    public function getDurationMonthsAttribute(): ?float
    {
        if (! $this->start_date || ! $this->end_date) {
            return null;
        }

        return round($this->start_date->diffInDays($this->end_date->addDay()) / 30.4375, 1);
    }
}
