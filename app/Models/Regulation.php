<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Regulation extends Model
{
    protected $guarded = [];
    protected $casts = ['enacted_date' => 'date', 'effective_date' => 'date', 'recorded_date' => 'date'];

    public function outgoing() { return $this->hasMany(RegulationRelation::class, 'from_regulation_id'); }
    public function incoming() { return $this->hasMany(RegulationRelation::class, 'to_regulation_id'); }
    public function versions() { return $this->hasMany(RegulationVersion::class); }
    public function impactReviews() { return $this->hasMany(ImpactReview::class); }
    public function rules() { return $this->hasMany(AppRule::class); }
    public function documents() { return $this->morphMany(Document::class, 'documentable'); }
    public function getLabelAttribute() { return $this->category.' '.$this->number.'/'.$this->year; }
}
