<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'employer_or_null';

    protected $guarded = [];
    

    
}
