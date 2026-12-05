<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingMaterial extends Model
{
    protected $guarded = [];

    protected $casts = ['shared_with_participants' => 'boolean'];

    public function training() { return $this->belongsTo(Training::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
}
