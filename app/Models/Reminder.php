<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Reminder extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person_or_null';

    protected $guarded = [];
    protected $casts = ['due_on' => 'date', 'sent_at' => 'datetime'];

    public function contract() { return $this->belongsTo(Contract::class); }
    public function person() { return $this->belongsTo(Person::class); }
    public function logs() { return $this->hasMany(NotificationLog::class); }
}
