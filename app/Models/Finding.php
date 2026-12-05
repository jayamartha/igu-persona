<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Finding extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person_or_null';

    protected $guarded = [];
    protected $casts = ['due_date' => 'date', 'closed_at' => 'datetime'];

    public function subject() { return $this->morphTo(); }
    public function person() { return $this->belongsTo(Person::class); }
    public function pic() { return $this->belongsTo(User::class, 'pic_id'); }
    public function closer() { return $this->belongsTo(User::class, 'closed_by'); }
}
