<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegulationRelation extends Model
{
    protected $guarded = [];
    

    public function from() { return $this->belongsTo(Regulation::class, 'from_regulation_id'); }
    public function to() { return $this->belongsTo(Regulation::class, 'to_regulation_id'); }
}
