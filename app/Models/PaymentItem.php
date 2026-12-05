<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentItem extends Model
{
    protected $guarded = [];
    

    public function payment() { return $this->belongsTo(Payment::class); }
    public function assignment() { return $this->belongsTo(Assignment::class); }
}
