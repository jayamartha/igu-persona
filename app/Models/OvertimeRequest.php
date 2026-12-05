<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class OvertimeRequest extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['work_date' => 'date', 'is_holiday' => 'boolean', 'reviewed_at' => 'datetime'];

    public function person() { return $this->belongsTo(Person::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
