@extends('layouts.app')

@push('head-script')
<style>
    .trustii-list { width: 100%; color: #173252; font-size: 14px; border-collapse: collapse; }
    .trustii-list :is(th, td) { padding: 16px 14px 16px 0; text-align: left; vertical-align: middle; }
    .trustii-list thead { color: #50657e; background: #f6f8fb; }
    .trustii-list :is(th, td):first-child { padding-left: 16px; }
    .trustii-list tbody { border-bottom: 1px solid #e1e8f0; }
    .trustii-list [hidden] { display: none !important; }
    .trustii-list a { color: #1959d4; font-weight: 600; overflow-wrap: anywhere; }
    .trustii-list a:hover { text-decoration: underline; }
    .trustii-badge { display: inline-block; padding: 4px 11px; border-radius: 16px; font-weight: 600; background: #eaf2ff; color: #194eb2; }
    .trustii-badge[data-status="Completed"] { background: #dcf8ed; color: #086445; }
    .trustii-badge:is([data-status="Suspended"], [data-status="Unconfirmed"]) { color: #95530c; background: #fff3dc; }
    .trustii-actions, .trustii-files { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .trustii-actions button { display: inline-flex; gap: 7px; align-items: center; padding: 9px 13px; border-radius: 8px; border: 1px solid #c7d8f1; color: #164fc2; background: #fff; font-weight: 600; }
    .trustii-actions button:hover, .trustii-actions button[aria-expanded="true"] { background: #edf4ff; }
    .trustii-actions button:disabled { cursor: wait; opacity: .65; }
    .trustii-message:not(:empty) { margin-top: 6px; color: #475f7e; font-size: 13px; }
    .trustii-message[data-error] { color: #aa263d; }
    .trustii-documents { background: #f7faff; }
    .trustii-documents p { color: #475f7e; margin: 6px 0; }
    .trustii-files a { padding: 8px 12px; border: 1px solid #d7e2f0; border-radius: 7px; background: white; }
    @media (max-width: 850px) {
        .trustii-list, .trustii-list tbody, .trustii-list tr, .trustii-list td { display: block; }
        .trustii-list thead { position: absolute; clip-path: inset(50%); width: 1px; height: 1px; overflow: hidden; }
        .trustii-list tbody { padding: 10px 0; border-top: 1px solid #e1e8f0; border-bottom: none; }
        .trustii-list tbody td, .trustii-list tbody td:first-child { padding: 6px 0; }
        .trustii-list tbody td[data-label]::before { content: attr(data-label); color: #50657e; margin-right: 10px; }
        .trustii-documents { padding: 10px; margin-top: 8px; border-radius: 8px; }
    }
</style>
@endpush

@section('content')
    <section class="rounded-xl border border-gray-200 bg-white p-5" aria-labelledby="trustii-heading">
        <h1 id="trustii-heading" class="text-lg font-semibold">Trustii Background Checks</h1>
        @if($unavailableReason)
            <div role="status" class="mt-4 rounded-lg bg-gray-50 p-4">
                <strong>Trustii is enabled for this workspace.</strong>
                <p class="mt-1">{{ $unavailableReason }}</p>
            </div>
        @else
            <p class="mt-2 text-sm text-gray-600">
                Open a candidate profile and select <strong>Trustii background check</strong> to send an invitation.
            </p>
            <a class="mt-4 inline-flex rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white"
               href="{{ tenant_route('admin.job-applications.table') }}">Open job applications</a>

            <h2 class="mt-6 font-semibold">Recent checks</h2>
            @if($checks->isEmpty())
                <p class="mt-2 text-sm text-gray-600">No checks have been requested for active candidates.</p>
            @else
                <table class="trustii-list mt-3" aria-label="Recent checks">
                    <thead>
                        <tr>
                            <th scope="col">Candidate</th>
                            <th scope="col">Status</th>
                            <th scope="col">Last updated</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    @foreach($checks as $check)
                        <tbody>
                            <tr>
                                <td>
                                    <a href="{{ tenant_route('admin.job-applications.table', ['open' => $check->id, 'tab' => 'details']) }}">
                                        {{ $check->full_name }}
                                    </a>
                                </td>
                                <td data-label="Status"><span class="trustii-badge" data-status="{{ $check->check_status }}">{{ $check->check_status }}</span></td>
                                <td data-label="Last updated" data-checked>{{ $check->checked_at }}</td>
                                <td>
                                    @if($check->inquiry_id)
                                        <div class="trustii-actions">
                                            <button type="button" data-refresh="{{ tenant_route('admin.job-applications.trustii', ['id' => $check->id]) }}">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M20 11a8 8 0 1 0-2 6M20 4v7h-7"/>
                                                </svg>
                                                Refresh status
                                            </button>
                                            <button type="button" data-documents="{{ tenant_route('admin.trustii.documents', ['id' => $check->id]) }}"
                                                    aria-expanded="false" aria-controls="trustii-docs-{{ $check->id }}"
                                                    @if(!in_array($check->check_status, ['Submitted', 'Completed'], true)) hidden @endif>
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M6 3h8l5 5v13H6zM14 3v6h5M9 13h7M9 17h7"/>
                                                </svg>
                                                Documents
                                            </button>
                                        </div>
                                        <p class="trustii-message" role="status"></p>
                                    @else
                                        Awaiting confirmation
                                    @endif
                                </td>
                            </tr>
                            @if($check->inquiry_id)
                                <tr class="trustii-documents" id="trustii-docs-{{ $check->id }}" hidden>
                                    <td colspan="4">
                                        <strong>Submitted documents</strong>
                                        <p role="status"></p>
                                        <div class="trustii-files">
                                            <a href="{{ tenant_route('admin.trustii.document', ['id' => $check->id, 'file' => 'identity']) }}"
                                               target="_blank" rel="noopener noreferrer">View ID document</a>
                                        </div>
                                        <p class="text-xs">Files open in a new tab or download. Trustii may restrict ID access until completion.</p>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    @endforeach
                </table>
                {{ $checks->links() }}
                <script>
                    (() => {
                        const table = document.querySelector('.trustii-list');
                        async function read(url, options = {}) {
                            const response = await fetch(url, { ...options, headers: { Accept: 'application/json', ...options.headers } });
                            if (!response.ok) throw new Error();
                            return response.json();
                        }

                        table.addEventListener('click', async event => {
                            const button = event.target.closest('button');
                            if (!button) return;
                            const row = button.closest('tbody');
                            const refresh = row.querySelector('[data-refresh]');
                            const documents = row.querySelector('[data-documents]');
                            const panel = row.querySelector('.trustii-documents');
                            const message = row.querySelector('.trustii-message');
                            const status = row.querySelector('[data-status]');
                            const hint = panel.querySelector('[role=status]');
                            const files = panel.querySelector('.trustii-files');

                            if (button === documents && !panel.hidden) {
                                panel.hidden = true;
                                documents.setAttribute('aria-expanded', 'false');
                                return;
                            }

                            refresh.disabled = documents.disabled = true;
                            try {
                                if (button === refresh) {
                                    message.removeAttribute('data-error');
                                    message.textContent = 'Refreshing status...';
                                    const data = await read(refresh.dataset.refresh, {
                                        method: 'POST',
                                        headers: { 'X-CSRF-TOKEN': @json(csrf_token()) },
                                        body: new URLSearchParams({ action: 'refresh' })
                                    });
                                    if (!data.status || !data.checked_at) throw new Error();
                                    status.textContent = status.dataset.status = data.status;
                                    row.querySelector('[data-checked]').textContent = data.checked_at;
                                    documents.hidden = !['Submitted', 'Completed'].includes(data.status);
                                    message.textContent = 'Status refreshed.';
                                    if (documents.hidden || panel.hidden) {
                                        panel.hidden = true;
                                        documents.setAttribute('aria-expanded', 'false');
                                        return;
                                    }
                                }

                                documents.setAttribute('aria-expanded', 'true');
                                panel.hidden = false;
                                files.replaceChildren(files.firstElementChild);
                                hint.textContent = 'Checking for uploads...';
                                try {
                                    const data = await read(documents.dataset.documents);
                                    for (const file of data.files) {
                                        const link = document.createElement('a');
                                        link.textContent = file.label;
                                        link.href = file.url;
                                        link.target = '_blank';
                                        link.rel = 'noopener noreferrer';
                                        files.append(link);
                                    }
                                    hint.textContent = data.files.length ? 'Select a file to open it.' :
                                        (!data.available || status.dataset.status === 'Submitted'
                                            ? 'Trustii has not released any uploads yet. Check again after completion.'
                                            : 'No additional documents were submitted.');
                                } catch {
                                    hint.textContent = 'Unable to load uploads. Check your Trustii access or try again.';
                                }
                            } catch {
                                message.setAttribute('data-error', '');
                                message.textContent = 'Could not refresh status. Try again.';
                            } finally {
                                refresh.disabled = documents.disabled = false;
                            }
                        });
                    })();
                </script>
            @endif
        @endif
    </section>
@endsection
