<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employer extends Model
{
    protected $guarded = [];
    

    public function persons() { return $this->hasMany(Person::class); }
    public function contracts() { return $this->hasMany(Contract::class); }
}
