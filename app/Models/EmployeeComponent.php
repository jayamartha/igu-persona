<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class EmployeeComponent extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date'];

    public function person() { return $this->belongsTo(Person::class); }
    public function component() { return $this->belongsTo(PayrollComponent::class, 'payroll_component_id'); }
}
