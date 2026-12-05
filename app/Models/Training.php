<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Training extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'department_or_null';

    protected $guarded = [];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'hours' => 'float'];

    public const CATEGORIES = ['internal' => 'Internal', 'eksternal' => 'Eksternal', 'sertifikasi' => 'Sertifikasi', 'wajib' => 'Wajib (K3/regulasi)'];
    public const STATUSES = ['rencana' => 'Rencana', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'batal' => 'Batal'];
    public const PARTICIPANT_STATUSES = ['terdaftar' => 'Terdaftar', 'hadir' => 'Hadir', 'tidak_hadir' => 'Tidak hadir', 'lulus' => 'Lulus', 'tidak_lulus' => 'Tidak lulus'];

    public function participants() { return $this->hasMany(TrainingParticipant::class); }
    public function people() { return $this->belongsToMany(Person::class, 'training_participants')->withPivot('status', 'score', 'certificate_no', 'certificate_expires_on', 'notes')->withTimestamps(); }
    public function materials() { return $this->hasMany(TrainingMaterial::class)->latest(); }
    public function department() { return $this->belongsTo(Department::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function getStatusBadgeAttribute(): string
    {
        return ['rencana' => 'b-blue', 'berjalan' => 'b-yellow', 'selesai' => 'b-green', 'batal' => 'b-gray'][$this->status] ?? 'b-gray';
    }

    public function getPeriodAttribute(): string
    {
        $s = $this->start_date; $e = $this->end_date;
        if (! $e || $e->isSameDay($s)) return $s->locale('id')->translatedFormat('d M Y');
        return $s->locale('id')->translatedFormat($s->isSameMonth($e) ? 'd' : 'd M').' – '.$e->locale('id')->translatedFormat('d M Y');
    }
}
