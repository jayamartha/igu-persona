<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class AssetHistory extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['date' => 'date'];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function person() { return $this->belongsTo(Person::class); }
}
