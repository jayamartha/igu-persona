<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChecklistItem extends Model
{
    protected $guarded = [];
    protected $casts = ['done' => 'boolean', 'done_at' => 'datetime'];

    public function checklist() { return $this->belongsTo(Checklist::class); }
}
