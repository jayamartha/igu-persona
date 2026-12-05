<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalStep extends Model
{
    protected $guarded = [];
    protected $casts = ['decided_at' => 'datetime'];

    public function request() { return $this->belongsTo(ApprovalRequest::class, 'approval_request_id'); }
    public function approver() { return $this->belongsTo(User::class, 'approver_id'); }
}
