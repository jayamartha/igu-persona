<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class DailyRate extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'department_or_null';

    protected $guarded = [];
    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date'];

    public function department() { return $this->belongsTo(Department::class); }
}
