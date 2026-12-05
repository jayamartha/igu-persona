<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppRule extends Model
{
    protected $guarded = [];
    protected $casts = ['parameters' => 'array', 'effective_from' => 'date', 'effective_to' => 'date', 'approved_date' => 'date'];

    public function regulation() { return $this->belongsTo(Regulation::class); }
}
