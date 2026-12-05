<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportBatch extends Model
{
    protected $guarded = [];
    protected $casts = ['promoted_at' => 'datetime'];

    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function rows() { return $this->hasMany(ImportRow::class)->orderBy('row_number'); }
}
