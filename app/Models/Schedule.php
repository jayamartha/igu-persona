<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['work_date' => 'date'];

    public function person() { return $this->belongsTo(Person::class); }
    public function shift() { return $this->belongsTo(Shift::class); }
    public function location() { return $this->belongsTo(Location::class); }
}
