<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    protected $guarded = [];
    protected $casts = ['read_at' => 'datetime'];

    public function reminder() { return $this->belongsTo(Reminder::class); }
    public function user() { return $this->belongsTo(User::class); }
}
