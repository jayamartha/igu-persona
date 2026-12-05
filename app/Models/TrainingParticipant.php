<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class TrainingParticipant extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];

    protected $casts = ['certificate_expires_on' => 'date', 'score' => 'float'];

    public function training() { return $this->belongsTo(Training::class); }
    public function person() { return $this->belongsTo(Person::class); }

    public function getStatusBadgeAttribute(): string
    {
        return ['terdaftar' => 'b-blue', 'hadir' => 'b-green', 'lulus' => 'b-green', 'tidak_hadir' => 'b-red', 'tidak_lulus' => 'b-red'][$this->status] ?? 'b-gray';
    }
}
