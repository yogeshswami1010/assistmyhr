<?php

namespace App\Http\Controllers\Admin;

use App\AtsEmailAttachment;
use App\CandidateClientReviewMessage;
use App\CandidateEmailMessage;

class AtsEmailAttachmentController extends AdminBaseController
{
    public function download(int $id)
    {
        abort_unless($this->user->cans('view_job_applications'), 403);
        $attachment = AtsEmailAttachment::findOrFail($id);
        if ($attachment->candidate_email_message_id) {
            abort_unless($this->user->cans('edit_job_applications'), 403);
            $exists = CandidateEmailMessage::whereKey($attachment->candidate_email_message_id)
                ->whereHas('application', fn ($query) => $query->whereNull('moved_to_trash_at'))->exists();
        } else {
            $exists = CandidateClientReviewMessage::whereKey($attachment->client_review_message_id)
                ->whereHas('review.application', fn ($query) => $query->whereNull('moved_to_trash_at'))->exists();
        }
        abort_unless($exists, 404);

        return response()->streamDownload(fn () => print(base64_decode($attachment->content)), $attachment->name, [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store',
        ]);
    }
}
