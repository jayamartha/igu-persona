<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'paid_at' => 'date'];

    public function person() { return $this->belongsTo(Person::class); }
    public function items() { return $this->hasMany(PaymentItem::class); }
    public function preparer() { return $this->belongsTo(User::class, 'prepared_by'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
    public function documents() { return $this->morphMany(Document::class, 'documentable'); }
}
