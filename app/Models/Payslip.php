<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Payslip extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['lines' => 'array', 'released' => 'boolean'];

    public function run() { return $this->belongsTo(PayrollRun::class, 'payroll_run_id'); }
    public function person() { return $this->belongsTo(Person::class); }
}
