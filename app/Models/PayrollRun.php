<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class PayrollRun extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'employer';

    protected $guarded = [];
    protected $casts = ['cutoff_start' => 'date', 'cutoff_end' => 'date', 'pay_date' => 'date', 'approved_at' => 'datetime'];

    public function employer() { return $this->belongsTo(Employer::class); }
    public function payslips() { return $this->hasMany(Payslip::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
}
