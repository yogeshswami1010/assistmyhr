<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ApplicantNote\StoreNote;
use App\ApplicantNote;
use App\Helper\Reply;
use App\User;
use App\Notifications\ApplicantNoteMention;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class ApplicantNoteController extends AdminBaseController
{
    public function store(StoreNote $request)
    {
        $note = new ApplicantNote();
        $note->note_text = $request->note;
        $note->user_id   = auth()->id();
        $note->job_application_id = $request->id;

        // Extract @mentions
        $mentionedIds = $this->extractAndStoreMentions($request->note, $note);
        $note->mentions = !empty($mentionedIds) ? array_values($mentionedIds) : null;
        $note->save();

        // Send notifications
        $this->sendMentionNotifications($note, $mentionedIds);

        $notes = ApplicantNote::with('user:id,name')
            ->where('job_application_id', $request->id)
            ->orderByDesc('created_at')
            ->get();

        $user = auth()->user();

        $view = view('admin.job-applications.partials.applicant-notes-list', compact('notes', 'user'))->render();

        return Reply::dataOnly(['status' => 'success', 'view' => $view]);
    }

    public function update(Request $request, $id)
    {
        $note = ApplicantNote::findOrFail($id);

        abort_unless($note->canEdit($this->user), 403, __('Only the author can edit this note within 24 hours of posting.'));

        $previousMentionIds = $this->normaliseMentionIds($note->mentions);
        $note->note_text = $request->note;

        // Re-extract mentions on edit
        $mentionedIds = $this->extractAndStoreMentions($request->note, $note);
        $note->mentions = !empty($mentionedIds) ? array_values($mentionedIds) : null;
        $note->save();

        // Send notifications for newly mentioned users
        $this->sendMentionNotifications($note, array_values(array_diff($mentionedIds, $previousMentionIds)));

        $notes = ApplicantNote::with('user:id,name')
            ->where('job_application_id', $note->job_application_id)
            ->orderByDesc('created_at')
            ->get();

        $user = auth()->user();

        $view = view('admin.job-applications.partials.applicant-notes-list', compact('notes', 'user'))->render();

        return Reply::dataOnly(['status' => 'success', 'view' => $view]);
    }

    public function destroy($id)
    {
        $note = ApplicantNote::findOrFail($id);
        abort_unless($note->canDelete($this->user), 403, __('The 24-hour deletion window has expired or you are not the author.'));
        $jobApplicationId = $note->job_application_id;
        $note->delete();

        $notes = ApplicantNote::with('user:id,name')
            ->where('job_application_id', $jobApplicationId)
            ->orderByDesc('created_at')
            ->get();

        $user = auth()->user();

        $view = view('admin.job-applications.partials.applicant-notes-list', compact('notes', 'user'))->render();

        return Reply::dataOnly(['status' => 'success', 'view' => $view]);
    }

    // ── Helpers ──────────────────────────────────────────────

    private function extractAndStoreMentions(string $text, ApplicantNote $note): array
    {
        preg_match_all('/@([a-zA-Z0-9_]+)/', $text, $matches);
        if (empty($matches[1])) return [];

        $mentionedIds = [];
        foreach ($matches[1] as $username) {
            $mentionName = str_replace('_', ' ', $username);
            $user = User::whereRaw('LOWER(name) = ?', [mb_strtolower($mentionName)])->first();

            // Backward compatibility for existing first-name mentions.
            if (! $user && ! str_contains($username, '_')) {
                $user = User::where('name', 'LIKE', $username . ' %')
                    ->orWhere('name', $username)
                    ->first();
            }
            if ($user && $user->id !== auth()->id()) {
                $mentionedIds[] = $user->id;
            }
        }

        return array_unique($mentionedIds);
    }

    private function sendMentionNotifications(ApplicantNote $note, array $userIds): void
    {
        if (empty($userIds)) return;

        $note->loadMissing(['jobApplication.job', 'user']);
        $users = User::whereIn('id', $userIds)->get();
        foreach ($users as $user) {
            $user->notify(new ApplicantNoteMention($note, auth()->user()));
        }
    }

    private function normaliseMentionIds($mentions): array
    {
        if (is_string($mentions)) {
            $decoded = json_decode($mentions, true);
            $mentions = is_array($decoded) ? $decoded : [];
        }

        return collect((array) $mentions)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
