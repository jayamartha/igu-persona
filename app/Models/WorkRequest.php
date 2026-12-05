<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class WorkRequest extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'department';

    protected $guarded = [];
    protected $casts = ['work_date' => 'date', 'work_date_end' => 'date'];

    public function department() { return $this->belongsTo(Department::class); }
    public function assignments() { return $this->hasMany(Assignment::class); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
}
