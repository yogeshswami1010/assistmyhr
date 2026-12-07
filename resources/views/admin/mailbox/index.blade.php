@extends('layouts.app')

@section('content')
<div class="rounded-2xl border border-slate-200 bg-white">
    <form method="GET" action="{{ route('admin.mailbox.index') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4">
        <label class="flex min-w-0 grow flex-col gap-1 text-sm font-semibold">
            Search emails
            <input type="search" name="q" value="{{ $search }}" maxlength="191" placeholder="Candidate, subject, or email address" class="rounded-lg border border-slate-300 px-3 py-2 font-normal">
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold">
            Filter
            <select name="filter" class="rounded-lg border border-slate-300 px-3 py-2 font-normal">
                @foreach(['all' => 'All messages', 'unread' => 'Unread replies', 'candidate' => 'Candidate emails', 'client' => 'Client reviews'] as $value => $label)
                    @continue($value === 'candidate' && !$user->cans('edit_job_applications'))
                    <option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Apply filters</button>
    </form>

    @forelse($messages as $message)
        @php($inbound = $message->direction === 'inbound')
        @php($unread = $inbound && !$message->read_at)
        <details class="border-b border-slate-200 px-4 py-3 {{ $unread ? 'bg-blue-50' : '' }}">
            <summary class="cursor-pointer text-sm">
                <span class="font-semibold text-slate-900">{{ $message->subject ?: __('No subject') }}</span>
                <span class="ml-2 rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-700">{{ $message->source === 'client' ? ($inbound ? 'Client reply' : 'Client review') : ($inbound ? 'Candidate reply' : 'Candidate email') }}</span>
                @if($unread)<span class="ml-2 text-xs font-semibold text-blue-800">Unread</span>@endif
                <span class="mt-1 block break-words text-xs text-slate-600">{{ $message->full_name }} @if($message->job_title) · {{ $message->job_title }} @endif · {{ $message->contact }} @if($message->message_at) · {{ \Illuminate\Support\Carbon::parse($message->message_at)->timezone($global->timezone)->format('M j, Y g:i A') }} @endif</span>
            </summary>
            <p class="my-3 whitespace-pre-wrap break-words text-sm text-slate-800">{{ $message->body }}</p>
            @if($message->source === 'client' && !$inbound && $message->mail_status !== 'sent')
                <p class="mb-2 text-xs text-amber-800">{{ $message->mail_status === 'failed' ? 'Email failed' : 'Email pending' }}</p>
            @endif
            <a href="{{ route('admin.job-applications.table', ['open' => $message->job_application_id, 'tab' => $message->source === 'client' ? 'client-reviews' : 'email-conversation']) }}" class="text-sm font-semibold text-blue-700 hover:underline">Open conversation</a>
        </details>
    @empty
        <p class="p-6 text-sm text-slate-600">No messages match your filters.</p>
    @endforelse

    @if($messages->hasPages())<div class="p-4">{{ $messages->links() }}</div>@endif
</div>
@endsection
