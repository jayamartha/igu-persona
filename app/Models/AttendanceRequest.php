<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class AttendanceRequest extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['work_date' => 'date', 'end_date' => 'date', 'reviewed_at' => 'datetime'];

    public function person() { return $this->belongsTo(Person::class); }
    public function attendance() { return $this->belongsTo(Attendance::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
