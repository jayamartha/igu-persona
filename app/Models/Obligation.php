<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Obligation extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person_or_null';

    protected $guarded = [];
    protected $casts = ['due_date' => 'date'];

    public function person() { return $this->belongsTo(Person::class); }
    public function contract() { return $this->belongsTo(Contract::class); }
}
