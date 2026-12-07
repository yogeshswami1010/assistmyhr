<?php

namespace App;

use App\Support\CandidateNotePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompanyGeneralComment extends Model
{
    use CandidateNotePermissions;
    use SoftDeletes;

    protected $fillable = ['company_id', 'user_id', 'comment'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
