<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['meta' => 'array', 'created_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function subject() { return $this->morphTo(); }
}
