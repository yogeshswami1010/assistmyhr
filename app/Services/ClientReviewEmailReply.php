<?php

namespace App\Services;

use App\CandidateClientReviewMessage;
use Ramsey\Uuid\Uuid;

class ClientReviewEmailReply
{
    public static function outgoingId(string $submissionId, string $fromAddress): string
    {
        $domain = substr(strrchr($fromAddress, '@') ?: '@localhost', 1);

        return 'ats-review-'.$submissionId.'@'.$domain;
    }

    public function store(array $reply, callable $body, ?callable $attachments = null): ?array
    {
        $parents = array_merge(CandidateEmailThread::ids($reply['in_reply_to'] ?? null), CandidateEmailThread::ids($reply['references'] ?? null));
        foreach ($parents as $parent) {
            if (!preg_match('/^ats-review-([0-9a-f-]{36})@[^@]+$/i', $parent, $match)) continue;

            $sender = strtolower(trim($reply['from_address']));
            $sent = CandidateClientReviewMessage::query()->where('submission_id', strtolower($match[1]))
                ->where('direction', 'outbound')->where('mail_status', 'sent')
                ->whereHas('review', fn ($query) => $query->whereRaw('LOWER(client_email) = ?', [$sender]))
                ->with('review:id,job_application_id,client_email')->first();
            if (!$sent) continue;

            $replyId = Uuid::uuid5(Uuid::NAMESPACE_URL, 'ats-client-review:'.$sent->candidate_client_review_id.':'.$reply['message_id'])->toString();
            $existing = $sent->review->messages()->where('submission_id', $replyId)->first();
            $message = $existing ?? $sent->review->messages()->firstOrCreate(['submission_id' => $replyId], [
                'direction' => 'inbound',
                'body_text' => trim($body()),
                'mail_status' => 'received',
                'created_at' => $reply['received_at'],
            ]);
            if ($attachments) AtsEmailAttachments::save('client', $message->id, $attachments());
            if ($message->wasRecentlyCreated) {
                try {
                    app(CandidateClientReviewService::class)->notify($sent->review, $message);
                } catch (\Throwable $error) {
                    report($error);
                }
            }

            return ['application_id' => $sent->review->job_application_id, 'status' => $message->wasRecentlyCreated ? 'imported' : 'unchanged', 'id' => $message->id];
        }

        return null;
    }
}
