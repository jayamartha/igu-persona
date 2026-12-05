<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImpactReview extends Model
{
    protected $guarded = [];
    protected $casts = ['due_date' => 'date'];

    public function regulation() { return $this->belongsTo(Regulation::class); }
}
