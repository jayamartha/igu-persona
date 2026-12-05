<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    protected $guarded = [];
    protected $casts = ['is_paid' => 'boolean', 'needs_attachment' => 'boolean'];

    
}
