<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'employer';

    protected $guarded = [];

    protected $casts = ['work_date' => 'date', 'verified_at' => 'datetime'];

    public function person() { return $this->belongsTo(Person::class); }
    public function contract() { return $this->belongsTo(Contract::class); }
    public function employer() { return $this->belongsTo(Employer::class); }
    public function department() { return $this->belongsTo(Department::class); }
    public function workRequest() { return $this->belongsTo(WorkRequest::class); }
    public function corrections() { return $this->hasMany(AttendanceCorrection::class); }
    public function paymentItem() { return $this->hasOne(PaymentItem::class); }
}
