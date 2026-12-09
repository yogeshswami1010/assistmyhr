<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AtsEmailAttachment extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $hidden = ['content', 'fingerprint'];

    public function getDownloadUrlAttribute(): string
    {
        return tenant_route('admin.email-attachments.download', $this->id, false);
    }
}
