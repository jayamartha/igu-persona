<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['work_date' => 'date', 'clock_in' => 'datetime', 'clock_out' => 'datetime', 'in_geofence' => 'boolean'];

    public function person() { return $this->belongsTo(Person::class); }
    public function shift() { return $this->belongsTo(Shift::class); }
}
