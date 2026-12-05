<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    

    public function person() { return $this->belongsTo(Person::class); }
    public function leaveType() { return $this->belongsTo(LeaveType::class); }
}
