<?php

namespace App\Support;

use App\User;

trait CandidateNotePermissions
{
    public function canEdit(User $user): bool
    {
        return $this->user_id !== null
            && (string) $this->user_id === (string) $user->getKey()
            && $this->created_at !== null
            && now()->getTimestamp() - $this->created_at->getTimestamp() < 24 * 60 * 60;
    }

    public function canDelete(User $user): bool
    {
        return $user->hasRole('admin') || $this->canEdit($user);
    }
}
