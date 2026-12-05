<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Placement extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['effective_date' => 'date'];

    public function person() { return $this->belongsTo(Person::class); }
    public function department() { return $this->belongsTo(Department::class); }
    public function position() { return $this->belongsTo(Position::class); }
    public function supervisor() { return $this->belongsTo(Person::class, 'supervisor_id'); }
    public function location() { return $this->belongsTo(Location::class); }
}
