<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use App\Support\Persona;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Person extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'employer';

    use SoftDeletes;

    protected $table = 'persons';

    protected $guarded = [];

    protected $hidden = ['nik', 'bank_account', 'npwp'];

    protected $casts = [
        'nik' => 'encrypted',
        'bank_account' => 'encrypted',
        'npwp' => 'encrypted',
        'birth_date' => 'date',
        'first_join_date' => 'date',
    ];

    public function department() { return $this->belongsTo(Department::class); }
    public function position() { return $this->belongsTo(Position::class); }
    public function employer() { return $this->belongsTo(Employer::class); }
    public function supervisor() { return $this->belongsTo(Person::class, 'supervisor_id'); }
    public function subordinates() { return $this->hasMany(Person::class, 'supervisor_id'); }
    public function location() { return $this->belongsTo(Location::class); }
    public function employments() { return $this->hasMany(Employment::class)->orderByDesc('start_date'); }
    public function placements() { return $this->hasMany(Placement::class)->orderByDesc('effective_date'); }
    public function payTerms() { return $this->hasMany(PayTerm::class)->orderByDesc('effective_date'); }
    public function contracts() { return $this->hasMany(Contract::class)->orderByDesc('start_date'); }
    public function documents() { return $this->hasMany(Document::class); }
    public function ownDocuments() { return $this->morphMany(Document::class, 'documentable'); }
    public function assignments() { return $this->hasMany(Assignment::class)->orderByDesc('work_date'); }
    public function payments() { return $this->hasMany(Payment::class)->orderByDesc('period_start'); }
    public function obligations() { return $this->hasMany(Obligation::class); }
    public function findings() { return $this->hasMany(Finding::class); }
    public function user() { return $this->hasOne(User::class); }
    public function schedules() { return $this->hasMany(Schedule::class); }
    public function attendances() { return $this->hasMany(Attendance::class)->orderByDesc('work_date'); }
    public function leaveRequests() { return $this->hasMany(LeaveRequest::class)->orderByDesc('start_date'); }
    public function leaveBalances() { return $this->hasMany(LeaveBalance::class); }
    public function overtimeRequests() { return $this->hasMany(OvertimeRequest::class)->orderByDesc('work_date'); }
    public function components() { return $this->hasMany(EmployeeComponent::class); }
    public function payslips() { return $this->hasMany(Payslip::class)->latest('id'); }
    public function assets() { return $this->hasMany(Asset::class); }
    public function letters() { return $this->hasMany(Letter::class)->latest('issued_date'); }
    public function checklists() { return $this->hasMany(Checklist::class); }
    public function reimbursements() { return $this->hasMany(Reimbursement::class)->latest('expense_date'); }

    public function currentContract()
    {
        return $this->hasOne(Contract::class)->whereNotIn('document_status', ['digantikan', 'dibatalkan'])
            ->latestOfMany('start_date');
    }

    /** Pembatasan di server: HOD hanya departemennya, personel hanya dirinya. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return match ($user->role) {
            'hod' => $q->where('persons.department_id', $user->department_id),
            'personel' => $q->where('persons.id', $user->person_id ?? 0),
            default => $q,
        };
    }

    public function getNikMaskedAttribute(): string
    {
        return $this->nik_last4 ? '************'.$this->nik_last4 : 'Belum diisi';
    }

    public function trainingParticipations() { return $this->hasMany(TrainingParticipant::class)->with('training')->join('trainings', 'trainings.id', '=', 'training_participants.training_id')->orderByDesc('trainings.start_date')->select('training_participants.*'); }

    public function photoVersion() { return $this->belongsTo(DocumentVersion::class, 'photo_version_id'); }

    /** URL pas foto (disajikan lewat rute berotorisasi), null bila belum ada. */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_version_id ? route('personel.foto', ['person' => $this->id, 'v' => $this->photo_version_id]) : null;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim(preg_replace('/[^A-Za-z ]/', ' ', $this->legal_name)));

        return strtoupper(substr($parts[0] ?? '', 0, 1).substr($parts[1] ?? '', 0, 1));
    }

    public function getCategoryLabelAttribute(): string { return Persona::label('categories', $this->category); }

    /** Kelengkapan data pokok & dokumen (0-100) beserta daftar yang kurang. */
    public function completeness(): array
    {
        $checks = [
            'NIK' => (bool) $this->nik_last4,
            'Tanggal lahir' => (bool) $this->birth_date,
            'Telepon' => (bool) $this->phone,
            'Alamat' => (bool) $this->address,
            'Kontak darurat' => (bool) $this->emergency_phone,
            'Tanggal masuk' => (bool) $this->first_join_date,
            'Departemen' => (bool) $this->department_id,
            'Jabatan' => (bool) $this->position_id,
            'BPJS Ketenagakerjaan' => (bool) $this->bpjs_tk_no,
        ];
        $cats = $this->relationLoaded('documents') ? $this->documents->pluck('category') : $this->documents()->pluck('category');
        foreach (config('persona.required_docs') as $c) {
            $checks['Dokumen: '.Persona::label('doc_categories', $c)] = $cats->contains($c);
        }
        $checks['Kontrak bertanda tangan (scan)'] = $cats->contains('naskah_ttd');
        $missing = array_keys(array_filter($checks, fn ($v) => ! $v));

        return ['percent' => (int) round(100 * (count($checks) - count($missing)) / count($checks)), 'missing' => $missing];
    }
}
