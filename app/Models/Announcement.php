<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'department_or_null';

    protected $guarded = [];
    protected $casts = ['publish_date' => 'date', 'expire_date' => 'date', 'pinned' => 'boolean'];

    public function department() { return $this->belongsTo(Department::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
