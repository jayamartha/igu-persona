<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentVersion extends Model
{
    protected $guarded = [];

    protected $casts = ['is_signed_copy' => 'boolean'];

    public function document() { return $this->belongsTo(Document::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
    public function previous() { return $this->belongsTo(DocumentVersion::class, 'previous_version_id'); }

    public function getSizeLabelAttribute(): string
    {
        $s = $this->size;

        return $s > 1048576 ? number_format($s / 1048576, 1, ',', '.').' MB' : number_format($s / 1024, 0, ',', '.').' KB';
    }

    public function isPreviewable(): bool
    {
        return in_array($this->mime, ['application/pdf', 'image/jpeg', 'image/png'], true);
    }
}
