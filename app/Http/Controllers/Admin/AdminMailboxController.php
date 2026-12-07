<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminMailboxController extends AdminBaseController
{
    public function index(Request $request)
    {
        abort_unless($this->user->cans('view_job_applications'), 403);

        $client = DB::table('candidate_client_review_messages as message')
            ->join('candidate_client_reviews as review', 'review.id', '=', 'message.candidate_client_review_id')
            ->select('message.id', 'review.job_application_id', 'message.direction', 'review.subject',
                'message.body_text as body', 'review.client_email as contact', 'message.read_at', 'message.mail_status')
            ->selectRaw("'client' as source, message.created_at as message_at");

        if ($this->user->cans('edit_job_applications')) {
            $candidate = DB::table('candidate_email_messages as message')
                ->select('message.id', 'message.job_application_id', 'message.direction', 'message.subject', 'message.body')
                ->selectRaw("CASE WHEN message.direction = 'inbound' THEN message.from_address ELSE message.to_address END as contact")
                ->addSelect('message.read_at')
                ->selectRaw("NULL as mail_status, 'candidate' as source, COALESCE(message.received_at, message.created_at) as message_at");
            $client->unionAll($candidate);
        }

        $input = $request->validate(['filter' => 'nullable|in:all,inbox,sent,unread,candidate,client', 'q' => 'nullable|string|max:191']);
        $filter = $input['filter'] ?? 'all';
        $search = trim($input['q'] ?? '');
        $this->pageTitle = 'Mailbox';
        $this->filter = $filter;
        $this->search = $search;
        $this->messages = DB::query()->fromSub($client, 'mail')
            ->join('job_applications as application', 'application.id', '=', 'mail.job_application_id')
            ->leftJoin('jobs as job', 'job.id', '=', 'application.job_id')
            ->whereNull('application.moved_to_trash_at')
            ->when(in_array($filter, ['client', 'candidate'], true), fn ($query) => $query->where('mail.source', $filter))
            ->when(in_array($filter, ['inbox', 'unread', 'sent'], true), fn ($query) => $query->where('mail.direction', $filter === 'sent' ? 'outbound' : 'inbound'))
            ->when($filter === 'unread', fn ($query) => $query->whereNull('mail.read_at'))
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(fn ($matches) => $matches->where('application.full_name', 'like', $term)
                    ->orWhere('mail.subject', 'like', $term)->orWhere('mail.contact', 'like', $term));
            })
            ->orderByDesc('mail.message_at')->orderBy('mail.source')->orderByDesc('mail.id')
            ->simplePaginate(25, ['mail.*', 'application.full_name', 'job.title as job_title'])->withQueryString();

        return response()->view('admin.mailbox.index', $this->data)->header('Cache-Control', 'no-store');
    }
}
