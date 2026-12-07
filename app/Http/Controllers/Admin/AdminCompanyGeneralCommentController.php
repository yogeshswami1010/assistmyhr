<?php

namespace App\Http\Controllers\Admin;

use App\CompanyGeneralComment;
use App\Helper\Reply;
use App\JobApplication;
use Illuminate\Http\Request;

class AdminCompanyGeneralCommentController extends AdminBaseController
{
    public function index($id)
    {
        return $this->renderComments($this->application($id));
    }

    public function store(Request $request, $id)
    {
        abort_unless($this->user->cans('edit_job_applications'), 403);
        $application = $this->application($id);
        $validated = $request->validate(['comment' => 'required|string|max:5000']);

        $this->comments($application)->create([
            'company_id' => $application->job->company_id,
            'user_id' => $this->user->id,
            'comment' => trim($validated['comment']),
        ]);

        return $this->renderComments($application);
    }

    public function update(Request $request, $id, $comment)
    {
        abort_unless($this->user->cans('edit_job_applications'), 403);
        $application = $this->application($id);
        $record = $this->comments($application)->findOrFail($comment);
        abort_unless($record->canEdit($this->user), 403, __('Only the author can edit this comment within 24 hours of posting.'));
        $validated = $request->validate(['comment' => 'required|string|max:5000']);
        $record->update(['comment' => trim($validated['comment'])]);

        return $this->renderComments($application);
    }

    public function destroy($id, $comment)
    {
        $application = $this->application($id);
        $record = $this->comments($application)->findOrFail($comment);
        abort_unless($this->user->hasRole('admin') || ($this->user->cans('edit_job_applications') && $record->canDelete($this->user)),
            403, __('The 24-hour deletion window has expired or you are not the author.'));
        $record->delete();

        return $this->renderComments($application);
    }

    private function application($id): JobApplication
    {
        abort_unless($this->user->cans('view_job_applications'), 403);
        $application = JobApplication::withTrashed()->with('job')->findOrFail($id);
        abort_unless($application->job?->company_id, 404);
        abort_unless((new CompanyGeneralComment)->getConnection()->getSchemaBuilder()->hasTable('company_general_comments'),
            503, __('General Comments are unavailable until the database update is applied to this workspace.'));

        return $application;
    }

    private function comments(JobApplication $application)
    {
        return CompanyGeneralComment::where('company_id', $application->job->company_id);
    }

    private function renderComments(JobApplication $application): array
    {
        $comments = $this->comments($application)->with('user:id,name')->latest('id')->get();

        return Reply::dataOnly(['status' => 'success', 'view' => view('admin.job-applications.partials.general-comments-list', [
            'application' => $application,
            'comments' => $comments,
            'user' => $this->user,
        ])->render()]);
    }
}
