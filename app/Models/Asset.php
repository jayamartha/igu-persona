<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person_or_null';

    protected $guarded = [];
    protected $casts = ['assigned_date' => 'date', 'returned_date' => 'date'];

    public function person() { return $this->belongsTo(Person::class); }
    public function histories() { return $this->hasMany(AssetHistory::class)->orderByDesc('date'); }
}
