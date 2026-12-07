<?php

namespace App\Http\Controllers\Admin;

use App\Helper\Reply;
use App\JobClientNote;
use Illuminate\Http\Request;

class AdminJobClientNoteController extends AdminBaseController
{
    public function store(Request $request)
    {
        abort_if(! $this->user->cans('edit_job_applications'), 403);

        $request->validate([
            'job_id'    => 'required|exists:jobs,id',
            'note_text' => 'required|string|max:5000',
        ]);

        JobClientNote::create([
            'job_id'    => $request->job_id,
            'user_id'   => $this->user->id,
            'note_text' => trim($request->note_text),
        ]);

        $notes = JobClientNote::with('user:id,name')
            ->where('job_id', $request->job_id)
            ->orderByDesc('created_at')
            ->get();

        $view = view('admin.job-applications.partials.client-notes-list', ['clientNotes' => $notes])->render();

        return Reply::dataOnly(['status' => 'success', 'view' => $view]);
    }

    public function update(Request $request, $id)
    {
        abort_if(! $this->user->cans('edit_job_applications'), 403);

        $note = JobClientNote::findOrFail($id);
        abort_unless($note->canEdit($this->user), 403, __('Only the author can edit this note within 24 hours of posting.'));
        $note->update(['note_text' => trim($request->note)]);

        $notes = JobClientNote::with('user:id,name')
            ->where('job_id', $note->job_id)
            ->orderByDesc('created_at')
            ->get();

        $view = view('admin.job-applications.partials.client-notes-list', ['clientNotes' => $notes])->render();

        return Reply::dataOnly(['status' => 'success', 'view' => $view]);
    }

    public function destroy(Request $request, $id)
    {
        $note = JobClientNote::findOrFail($id);
        abort_unless($this->user->hasRole('admin') || ($this->user->cans('edit_job_applications') && $note->canDelete($this->user)),
            403, __('The 24-hour deletion window has expired or you are not the author.'));
        $jobId = $note->job_id;
        $note->delete();

        $notes = JobClientNote::with('user:id,name')
            ->where('job_id', $jobId)
            ->orderByDesc('created_at')
            ->get();

        $view = view('admin.job-applications.partials.client-notes-list', ['clientNotes' => $notes])->render();

        return Reply::dataOnly(['status' => 'success', 'view' => $view]);
    }
}
