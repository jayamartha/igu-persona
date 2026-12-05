<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];
    protected $casts = ['value' => 'array'];

    public static function get(string $key, $default = null) { return optional(static::where('key', $key)->first())->value ?? $default; }
}
