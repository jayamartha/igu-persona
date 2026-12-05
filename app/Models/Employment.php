<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Employment extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'employer';

    protected $guarded = [];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function person() { return $this->belongsTo(Person::class); }
    public function employer() { return $this->belongsTo(Employer::class); }
    public function contracts() { return $this->hasMany(Contract::class); }
}
