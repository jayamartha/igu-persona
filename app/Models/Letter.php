<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Letter extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'person';

    protected $guarded = [];
    protected $casts = ['issued_date' => 'date'];

    public function template() { return $this->belongsTo(LetterTemplate::class, 'letter_template_id'); }
    public function person() { return $this->belongsTo(Person::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
