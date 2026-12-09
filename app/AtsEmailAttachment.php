<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AtsEmailAttachment extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $hidden = ['content', 'fingerprint'];

    public function previewMime(): ?string
    {
        return match (strtolower(pathinfo($this->name, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'txt' => 'text/plain',
            default => null,
        };
    }

    public function previewUrl(): ?string
    {
        return $this->previewMime()
            ? tenant_route('admin.email-attachments.preview', $this->id, false)
            : null;
    }

    public function getDownloadUrlAttribute(): string
    {
        return tenant_route('admin.email-attachments.download', $this->id, false);
    }
}
