<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Amendment extends Model
{
    protected $guarded = [];
    protected $casts = ['signed_date' => 'date', 'effective_date' => 'date'];

    public function contract() { return $this->belongsTo(Contract::class); }
    public function documents() { return $this->morphMany(Document::class, 'documentable'); }
}
