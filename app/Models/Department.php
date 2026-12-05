<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'employer_or_null';

    protected $guarded = [];
    

    public function positions() { return $this->hasMany(Position::class); }
    public function persons() { return $this->hasMany(Person::class); }
    public function head() { return $this->belongsTo(Person::class, 'head_person_id'); }
    public function employer() { return $this->belongsTo(Employer::class); }
}
