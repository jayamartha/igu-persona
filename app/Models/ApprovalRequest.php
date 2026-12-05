<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class ApprovalRequest extends Model
{
    use BelongsToTenant;

    public const TENANT_VIA = 'subject';
    public const TENANT_SUBJECTS = [Contract::class, Payment::class, PayrollRun::class, WorkRequest::class];

    protected $guarded = [];
    protected $casts = ['snapshot' => 'array'];

    public function steps() { return $this->hasMany(ApprovalStep::class)->orderBy('step_no'); }
    public function subject() { return $this->morphTo(); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
    public function currentStep() { return $this->steps->firstWhere('step_no', $this->current_step); }
}
