<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegulationVersion extends Model
{
    protected $guarded = [];
    protected $casts = ['obtained_date' => 'date'];

    public function regulation() { return $this->belongsTo(Regulation::class); }
}
