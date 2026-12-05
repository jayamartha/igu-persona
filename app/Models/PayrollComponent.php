<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollComponent extends Model
{
    protected $guarded = [];
    protected $casts = ['is_fixed' => 'boolean', 'taxable' => 'boolean', 'bpjs_base' => 'boolean'];

    
}
