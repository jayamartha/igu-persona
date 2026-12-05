<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Checklist extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['target_date' => 'date'];

    public function person() { return $this->belongsTo(Person::class); }
    public function items() { return $this->hasMany(ChecklistItem::class); }
}
