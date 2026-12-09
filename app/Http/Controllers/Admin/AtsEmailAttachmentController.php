<?php

namespace App\Http\Controllers\Admin;

use App\AtsEmailAttachment;
use App\CandidateClientReviewMessage;
use App\CandidateEmailMessage;
use Symfony\Component\HttpFoundation\HeaderUtils;

class AtsEmailAttachmentController extends AdminBaseController
{
    public function download(int $id)
    {
        $attachment = $this->authorizedAttachment($id);

        return response()->streamDownload(fn () => print(base64_decode($attachment->content)), $attachment->name, [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store',
        ]);
    }

    public function preview(int $id)
    {
        $attachment = $this->authorizedAttachment($id);
        $mime = $attachment->previewMime();
        $content = base64_decode($attachment->content, true);
        abort_unless($mime && is_string($content) && (new \finfo(FILEINFO_MIME_TYPE))->buffer($content) === $mime, 415, 'This file cannot be previewed. Use Download to open it.');

        return response($content, 200, [
            'Content-Type' => $mime === 'text/plain' ? 'text/plain; charset=UTF-8' : $mime,
            'Content-Disposition' => HeaderUtils::makeDisposition('inline', $attachment->name, 'attachment'),
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function authorizedAttachment(int $id): AtsEmailAttachment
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

        return $attachment;
    }
}
