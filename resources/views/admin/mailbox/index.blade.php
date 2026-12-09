@extends('layouts.app')
@section('hide-ra-page-header', true)

@push('head-script')
<style>
    .mailbox { display:grid; grid-template-columns:var(--mailbox-folders-width,165px) minmax(245px, 340px) minmax(0, 1fr); min-height:560px; height:calc(100dvh - 170px); overflow:hidden; border:1px solid #dce4ee; border-radius:16px; background:#fff; color:#17243b; }
    .mailbox[data-folders-collapsed="true"] { --mailbox-folders-width:60px; }
    .mailbox button { font:inherit; cursor:pointer; }
    .mailbox a:focus-visible, .mailbox button:focus-visible, .mailbox input:focus-visible { outline:2px solid #2864d7; outline-offset:-2px; }
    .mailbox-folders { display:flex; flex-direction:column; background:#f4f7fc; border-right:1px solid #e0e7f0; padding:14px 10px; overflow:auto; }
    .mailbox-folder { display:flex; flex-shrink:0; align-items:center; gap:9px; padding:9px 11px; border-radius:8px; color:#344969; font-size:13px; white-space:nowrap; }
    .mailbox-folder:hover, .mailbox-folder[aria-current] { background:#e4edff; color:#1b4da6; }
    .mailbox-folder[aria-current] { font-weight:750; }
    .mailbox-folder i { width:15px; text-align:center; }
    .mailbox .mailbox-compose { display:flex; align-items:center; gap:8px; flex-shrink:0; margin:0 6px 10px; padding:9px 12px; border:0; border-radius:8px; background:#2457b5; color:#fff; font-size:13px; font-weight:700; white-space:nowrap; }
    .mailbox .mailbox-folders-toggle { display:flex; align-items:center; gap:10px; width:100%; min-height:40px; margin:auto 0 0; padding:8px 12px; flex-shrink:0; border:1px solid #344562; border-radius:10px; background:#172842; color:#edf3ff; font-size:13px; white-space:nowrap; }
    .mailbox .mailbox-folders-toggle:hover { background:#243957; }
    .mailbox-folders-chevron { display:flex; align-items:center; flex-shrink:0; }
    .mailbox-folders-chevron::before, .mailbox-folders-chevron::after { content:""; width:8px; height:8px; border:solid currentColor; border-width:0 0 2px 2px; transform:rotate(45deg); }
    .mailbox-folders-chevron::after { margin-left:-3px; }
    .mailbox-folders-toggle[aria-expanded="false"] .mailbox-folders-chevron { transform:rotate(180deg); }
    .mailbox[data-folders-collapsed="true"] .mailbox-folders-toggle { justify-content:center; padding-inline:0; }
    .mailbox[data-folders-collapsed="true"] .mailbox-folder-label { display:none; }
    .mailbox[data-folders-collapsed="true"] .mailbox-folder,
    .mailbox[data-folders-collapsed="true"] .mailbox-compose { justify-content:center; padding-inline:0; min-width:38px; min-height:36px; }
    .mailbox[data-folders-collapsed="true"] .mailbox-compose { margin-inline:0; }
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
    .mailbox-reader-attachments { padding:14px 24px; background:#f8fafc; border-bottom:1px solid #e0e7f0; }
    .mailbox-reader-attachments .ats-attachments { margin:0; }
    .mailbox-thread { display:inline-block; margin-top:8px; font-weight:650; font-size:13px; color:#1b4da6; }
    .mailbox-empty { padding:22px; color:#50627d; font-size:13px; }
    .mailbox-back { display:none; border:0; background:#f4f7fc; padding:10px 14px; text-align:left; color:#1b4da6; }
    @media(max-width:1050px) {
        .mailbox { grid-template-columns:minmax(0, 1fr); grid-template-rows:auto minmax(0, 1fr); height:calc(100dvh - 145px); min-height:400px; }
        .mailbox-folders { flex-direction:row; gap:4px; border-right:0; border-bottom:1px solid #e0e7f0; padding:8px; }
        .mailbox .mailbox-folders-toggle, .mailbox .mailbox-compose { margin:0; }
        .mailbox .mailbox-folders-toggle { width:auto; }
        .mailbox[data-folders-collapsed="true"] .mailbox-folders-toggle { width:40px; }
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
    <nav class="mailbox-folders" id="mailbox-folders" aria-label="Mail folders">
        @if($user->cans('edit_job_applications'))
            <button type="button" class="mailbox-compose" id="mailbox-compose" aria-haspopup="dialog" aria-label="Send Mail" title="Send Mail"><i class="fa fa-pencil" aria-hidden="true"></i><span class="mailbox-folder-label">Send Mail</span></button>
        @endif
        @foreach($folders as $value => [$label, $icon])
            @continue($value === 'candidate' && !$user->cans('edit_job_applications'))
            <a class="mailbox-folder" href="{{ route('admin.mailbox.index', ['filter' => $value]) }}" aria-label="{{ $label }}" title="{{ $label }}" @if($filter === $value) aria-current="page" @endif>
                <i class="fa fa-{{ $icon }}" aria-hidden="true"></i><span class="mailbox-folder-label">{{ $label }}</span>
            </a>
        @endforeach
        <button type="button" class="mailbox-folders-toggle" id="mailbox-folders-toggle" aria-controls="mailbox-folders" aria-expanded="true" aria-label="Collapse mail folders" title="Collapse mail folders">
            <span class="mailbox-folders-chevron" aria-hidden="true"></span>
            <span class="mailbox-folder-label">Collapse</span>
        </button>
    </nav>

    <section class="mailbox-list" aria-labelledby="mailbox-folder-heading">
        <form class="mailbox-search" method="GET" action="{{ route('admin.mailbox.index') }}">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input type="search" name="q" value="{{ $search }}" maxlength="191" placeholder="Search mail" aria-label="Search by candidate, subject, or email address">
            <button type="submit">Search</button>
        </form>
        <h2 id="mailbox-folder-heading">{{ $folders[$filter][0] }}</h2>
        <div class="mailbox-rows">
            @forelse($messageRows as $message)
                @php
                    $inbound = $message->direction === 'inbound';
                    $unread = $inbound && !$message->read_at;
                    $key = $message->source.'-'.$message->id;
                    $subject = $message->subject ?: __('No subject');
                    $date = $message->message_at ? \Illuminate\Support\Carbon::parse($message->message_at)->timezone($global->timezone) : null;
                    $kind = $message->source === 'client' ? ($inbound ? 'Client reply' : 'Client review') : ($inbound ? 'Candidate reply' : 'Candidate email');
                @endphp
                <button class="mailbox-row" type="button" data-message="{{ $key }}" @if($key === $selectedMessage) data-restore-message @endif aria-pressed="false" aria-controls="mailbox-reader-content">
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
                        <a class="mailbox-thread" href="{{ tenant_route('admin.job-applications.table', ['open' => $message->job_application_id, 'tab' => $message->source === 'client' ? 'client-reviews' : 'email-conversation', 'from' => 'mailbox', 'mailbox_filter' => $filter, 'mailbox_q' => $search, 'mailbox_page' => $messages->currentPage(), 'mailbox_message' => $key]) }}">Open conversation →</a>
                    </header>
                    @if(!empty($attachments[$message->source][$message->id]))
                        <div class="mailbox-reader-attachments">
                            @include('admin.partials.email-attachment-links', ['files' => $attachments[$message->source][$message->id]])
                        </div>
                    @endif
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
    @include('admin.partials.candidate-communications', ['showCommunicationToolbar' => false, 'recipientSearchUrl' => route('admin.mailbox.recipients')])
@endif
@endsection

@push('footer-script')
<script>
    (() => {
        const mailbox = document.getElementById('ats-mailbox');
        const foldersToggle = document.getElementById('mailbox-folders-toggle');
        const folderPreference = 'ats-mailbox-folders-collapsed';
        function setFolderCollapse(collapsed) {
            mailbox.dataset.foldersCollapsed = String(collapsed);
            foldersToggle.setAttribute('aria-expanded', String(!collapsed));
            const label = collapsed ? 'Expand mail folders' : 'Collapse mail folders';
            foldersToggle.setAttribute('aria-label', label);
            foldersToggle.title = label;
        }
        try {
            setFolderCollapse(localStorage.getItem(folderPreference) === 'true');
        } catch {
            setFolderCollapse(false);
        }
        foldersToggle.addEventListener('click', () => {
            const collapsed = mailbox.dataset.foldersCollapsed !== 'true';
            setFolderCollapse(collapsed);
            try { localStorage.setItem(folderPreference, String(collapsed)); } catch { /* Storage can be unavailable. */ }
        });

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
        const restored = mailbox.querySelector('[data-restore-message]');
        const initial = restored ?? mailbox.querySelector('[data-message]');
        if (initial) readMessage(initial);
        if (restored) {
            restored.scrollIntoView({ block: 'nearest' });
            mailbox.dataset.reading = 'true';
        }

        document.getElementById('mailbox-compose')?.addEventListener('click', () => window.ccOpen('email', []));
    })();
</script>
@endpush
