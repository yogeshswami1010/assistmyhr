@extends('layouts.app')

@push('head-script')
<style>
    .mailbox { display:grid; grid-template-columns:165px minmax(245px, 340px) minmax(0, 1fr); min-height:560px; height:calc(100dvh - 170px); overflow:hidden; border:1px solid #dce4ee; border-radius:16px; background:#fff; color:#17243b; }
    .mailbox button { font:inherit; cursor:pointer; }
    .mailbox a:focus-visible, .mailbox button:focus-visible, .mailbox input:focus-visible { outline:2px solid #2864d7; outline-offset:-2px; }
    .mailbox-folders { background:#f4f7fc; border-right:1px solid #e0e7f0; padding:14px 10px; overflow:auto; }
    .mailbox-folder { display:flex; align-items:center; gap:9px; padding:9px 11px; border-radius:8px; color:#344969; font-size:13px; white-space:nowrap; }
    .mailbox-folder:hover, .mailbox-folder[aria-current] { background:#e4edff; color:#1b4da6; }
    .mailbox-folder[aria-current] { font-weight:750; }
    .mailbox-folder i { width:15px; text-align:center; }
    .mailbox .mailbox-compose { display:block; flex-shrink:0; margin:0 6px 10px; padding:9px 12px; border:0; border-radius:8px; background:#2457b5; color:#fff; font-size:13px; font-weight:700; }
    .mailbox-recipient-dialog { width:min(460px, 94vw); max-height:90dvh; margin:auto; padding:20px; border:1px solid #dce4ee; border-radius:12px; background:#fff; color:#17243b; }
    .mailbox-recipient-dialog::backdrop { background:#17243b80; }
    .mailbox-recipient-dialog input, .mailbox-recipient-dialog select { width:100%; margin:5px 0 10px; padding:8px; border:1px solid #d9e3f0; border-radius:8px; }
    .mailbox-list, .mailbox-reader { min-width:0; min-height:0; display:flex; flex-direction:column; }
    .mailbox-list { border-right:1px solid #e0e7f0; }
    .mailbox-search { display:flex; gap:7px; padding:14px; border-bottom:1px solid #e0e7f0; }
    .mailbox-search input { min-width:0; width:100%; border:1px solid #d9e3f0; border-radius:8px; background:#f7f9fc; padding:8px 10px; font-size:13px; }
    .mailbox-search button { border:0; border-radius:8px; padding:7px 11px; color:#fff; background:#2457b5; font-size:13px; }
    .mailbox-list h2 { margin:0; padding:12px 15px; font-size:14px; font-weight:750; }
    .mailbox-rows, .mailbox-reader-content { min-height:0; overflow:auto; }
    .mailbox-row { display:block; position:relative; width:100%; background:#fff; border:0; border-top:1px solid #e9edf4; padding:12px 15px; text-align:left; color:inherit; }
    .mailbox-row:hover { background:#f6f8fc; }
    .mailbox-row[aria-pressed="true"] { background:#eaf1ff; box-shadow:inset 3px 0 #2864d7; }
    .mailbox-row-top { display:flex; align-items:center; justify-content:space-between; gap:8px; }
    .mailbox-row-top time, .mailbox-row-preview { font-size:11px; color:#50627d; }
    .mailbox-row-top time { flex-shrink:0; }
    .mailbox-contact, .mailbox-subject, .mailbox-row-preview { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .mailbox-contact { font-size:13px; font-weight:650; }
    .mailbox-subject { margin-top:4px; font-size:13px; }
    .mailbox-row-preview { margin-top:4px; }
    .mailbox-unread { display:inline-block; width:7px; height:7px; background:#2864d7; border-radius:50%; margin-right:5px; }
    .mailbox-paging { border-top:1px solid #e0e7f0; padding:10px 14px; }
    .mailbox-reader-content { flex:1; }
    .mailbox-reader-header { border-bottom:1px solid #e0e7f0; padding:22px 24px; overflow-wrap:anywhere; }
    .mailbox-reader-header h2 { margin:0 0 12px; font-size:21px; font-weight:750; }
    .mailbox-reader-header p { margin:5px 0; font-size:13px; color:#465a76; }
    .mailbox-reader-body { margin:0; padding:22px 24px; white-space:pre-wrap; overflow-wrap:anywhere; font-size:14px; line-height:1.65; }
    .mailbox-thread { display:inline-block; margin-top:8px; font-weight:650; font-size:13px; color:#1b4da6; }
    .mailbox-empty { padding:22px; color:#50627d; font-size:13px; }
    .mailbox-back { display:none; border:0; background:#f4f7fc; padding:10px 14px; text-align:left; color:#1b4da6; }
    @media(max-width:1050px) {
        .mailbox { grid-template-columns:minmax(0, 1fr); grid-template-rows:auto minmax(0, 1fr); height:calc(100dvh - 145px); min-height:400px; }
        .mailbox-folders { display:flex; gap:4px; border-right:0; border-bottom:1px solid #e0e7f0; padding:8px; }
        .mailbox-list { border-right:0; }
        .mailbox-reader, .mailbox[data-reading="true"] .mailbox-list { display:none; }
        .mailbox[data-reading="true"] .mailbox-reader { display:flex; }
        .mailbox-back { display:block; }
    }
</style>
@endpush

@section('content')
@php
    $folders = ['all' => ['All mail', 'envelope'], 'inbox' => ['Inbox', 'inbox'], 'sent' => ['Sent', 'paper-plane'],
        'unread' => ['Unread', 'circle'], 'candidate' => ['Candidates', 'user'], 'client' => ['Clients', 'building']];
@endphp
<div class="mailbox" id="ats-mailbox">
    <nav class="mailbox-folders" aria-label="Mail folders">
        @if($user->cans('edit_job_applications'))
            <button type="button" class="mailbox-compose" id="mailbox-compose" aria-haspopup="dialog">Send Mail</button>
        @endif
        @foreach($folders as $value => [$label, $icon])
            @continue($value === 'candidate' && !$user->cans('edit_job_applications'))
            <a class="mailbox-folder" href="{{ route('admin.mailbox.index', array_filter(['filter' => $value, 'q' => $search], fn ($value) => $value !== '')) }}" @if($filter === $value) aria-current="page" @endif>
                <i class="fa fa-{{ $icon }}" aria-hidden="true"></i>{{ $label }}
            </a>
        @endforeach
    </nav>

    <section class="mailbox-list" aria-labelledby="mailbox-folder-heading">
        <form class="mailbox-search" method="GET" action="{{ route('admin.mailbox.index') }}">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input type="search" name="q" value="{{ $search }}" maxlength="191" placeholder="Search mail" aria-label="Search by candidate, subject, or email address">
            <button type="submit">Search</button>
        </form>
        <h2 id="mailbox-folder-heading">{{ $folders[$filter][0] }}</h2>
        <div class="mailbox-rows">
            @forelse($messages as $message)
                @php
                    $inbound = $message->direction === 'inbound';
                    $unread = $inbound && !$message->read_at;
                    $key = $message->source.'-'.$message->id;
                    $subject = $message->subject ?: __('No subject');
                    $date = $message->message_at ? \Illuminate\Support\Carbon::parse($message->message_at)->timezone($global->timezone) : null;
                    $kind = $message->source === 'client' ? ($inbound ? 'Client reply' : 'Client review') : ($inbound ? 'Candidate reply' : 'Candidate email');
                @endphp
                <button class="mailbox-row" type="button" data-message="{{ $key }}" aria-pressed="false" aria-controls="mailbox-reader-content">
                    <span class="mailbox-row-top">
                        <span class="mailbox-contact">@if($unread)<span class="mailbox-unread" aria-label="Unread"></span>@endif{{ $message->source === 'client' ? $message->contact : $message->full_name }}</span>
                        @if($date)<time datetime="{{ $date->toIso8601String() }}">{{ $date->format('M j, Y') }}</time>@endif
                    </span>
                    <span class="mailbox-subject">{{ $subject }}</span>
                    <span class="mailbox-row-preview">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish((string) $message->body), 95) }}</span>
                </button>
                <template id="mailbox-message-{{ $key }}">
                    <header class="mailbox-reader-header">
                        <h2 tabindex="-1">{{ $subject }}</h2>
                        <p><strong>{{ $inbound ? 'From' : 'To' }}</strong> {{ $message->contact }} · {{ $kind }}</p>
                        <p>{{ $message->full_name }} @if($message->job_title) · {{ $message->job_title }} @endif @if($date) · {{ $date->format('M j, Y g:i A') }} @endif</p>
                        @if($message->source === 'client' && !$inbound && $message->mail_status !== 'sent')
                            <p>{{ $message->mail_status === 'failed' ? 'Email failed' : 'Email pending' }}</p>
                        @endif
                        <a class="mailbox-thread" href="{{ route('admin.job-applications.table', ['open' => $message->job_application_id, 'tab' => $message->source === 'client' ? 'client-reviews' : 'email-conversation']) }}">Open conversation →</a>
                    </header>
                    <p class="mailbox-reader-body">{{ $message->body }}</p>
                </template>
            @empty
                <p class="mailbox-empty">No messages match your filters.</p>
            @endforelse
        </div>
        @if($messages->hasPages())<div class="mailbox-paging">{{ $messages->links() }}</div>@endif
    </section>

    <section class="mailbox-reader" aria-label="Reading pane">
        <button class="mailbox-back" type="button">← Back to messages</button>
        <div id="mailbox-reader-content" class="mailbox-reader-content">
            <p class="mailbox-empty">Select a message to read it here.</p>
        </div>
    </section>
</div>
@if($user->cans('edit_job_applications'))
    <dialog id="mailbox-recipient-dialog" class="mailbox-recipient-dialog" aria-labelledby="mailbox-recipient-heading">
        <h2 id="mailbox-recipient-heading" class="mb-3 text-lg font-semibold">Send Mail</h2>
        <form id="mailbox-recipient-search" action="{{ route('admin.mailbox.recipients') }}">
            <label for="mailbox-recipient-query">Find a candidate</label>
            <input id="mailbox-recipient-query" name="q" type="search" minlength="2" maxlength="191" placeholder="Name or email address" required autofocus>
            <button class="rounded-lg border border-slate-300 px-3 py-2" type="submit">Search</button>
        </form>
        <p id="mailbox-recipient-status" class="my-2 text-sm" role="status"></p>
        <label for="mailbox-recipient">Recipient</label>
        <select id="mailbox-recipient" disabled><option value="">Choose a candidate</option></select>
        <div class="flex justify-end gap-2">
            <form method="dialog"><button class="rounded-lg border border-slate-300 px-3 py-2" type="submit">Cancel</button></form>
            <button class="rounded-lg bg-blue-700 px-3 py-2 font-semibold text-white disabled:opacity-50" id="mailbox-compose-continue" type="button" disabled>Continue</button>
        </div>
    </dialog>
    @include('admin.partials.candidate-communications', ['showCommunicationToolbar' => false])
@endif
@endsection

@push('footer-script')
<script>
    (() => {
        const mailbox = document.getElementById('ats-mailbox');
        const reader = document.getElementById('mailbox-reader-content');
        let selected;

        function readMessage(row, focusReader = false) {
            const message = document.getElementById(`mailbox-message-${row.dataset.message}`);
            selected?.setAttribute('aria-pressed', 'false');
            selected = row;
            selected.setAttribute('aria-pressed', 'true');
            reader.replaceChildren(message.content.cloneNode(true));
            reader.scrollTop = 0;
            if (focusReader) {
                mailbox.dataset.reading = 'true';
                reader.querySelector('h2').focus();
            }
        }

        mailbox.querySelector('.mailbox-rows').addEventListener('click', event => {
            const row = event.target.closest('[data-message]');
            if (row) readMessage(row, true);
        });
        mailbox.querySelector('.mailbox-back').addEventListener('click', () => {
            delete mailbox.dataset.reading;
            selected?.focus();
        });
        const first = mailbox.querySelector('[data-message]');
        if (first) readMessage(first);

        const compose = document.getElementById('mailbox-compose');
        if (!compose) return;

        const dialog = document.getElementById('mailbox-recipient-dialog');
        const search = document.getElementById('mailbox-recipient-search');
        const recipient = document.getElementById('mailbox-recipient');
        const next = document.getElementById('mailbox-compose-continue');
        const status = document.getElementById('mailbox-recipient-status');
        let pending;

        compose.addEventListener('click', () => dialog.showModal());
        dialog.addEventListener('close', () => pending?.abort());
        recipient.addEventListener('change', () => { next.disabled = !recipient.value; });
        search.addEventListener('submit', async event => {
            event.preventDefault();
            pending?.abort();
            const request = new AbortController();
            pending = request;
            recipient.replaceChildren(new Option('Choose a candidate', ''));
            recipient.disabled = next.disabled = true;
            status.textContent = 'Searching…';
            try {
                const url = new URL(search.action);
                url.searchParams.set('q', new FormData(search).get('q').trim());
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
                if (!response.ok) throw new Error('Search failed');
                const { recipients } = await response.json();
                if (request.signal.aborted) return;
                for (const candidate of recipients) {
                    const label = [candidate.full_name, candidate.email, candidate.job_title].filter(Boolean).join(' · ');
                    recipient.add(new Option(label, candidate.id));
                }
                recipient.disabled = !recipients.length;
                status.textContent = recipients.length ? 'Select a recipient.' : 'No matching candidates with email addresses.';
            } catch {
                if (!request.signal.aborted) status.textContent = 'Could not search for candidates. Try again.';
            }
        });
        next.addEventListener('click', () => {
            if (!recipient.value || typeof window.ccOpen !== 'function') return;
            dialog.close();
            window.ccOpen('email', [{ type: 'application', id: Number(recipient.value) }]);
        });
    })();
</script>
@endpush
