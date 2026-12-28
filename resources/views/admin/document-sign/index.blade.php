@extends('layouts.app')

@section('page-subtitle', 'Send PDFs to clients and applicants for signature through Zoho Sign.')

@section('content')
    @if(!empty($canConnectSender))
        <div class="sign-overview mb-4">
            <div class="sign-overview-header">
                <div>
                    <strong>{{ $senderEmail ? 'Connected to Zoho Sign' : 'Workspace signing account' }}</strong>
                    @if($senderEmail)<p>{{ $senderEmail }}</p>@endif
                    <p class="text-sm text-gray-600">Use your Zoho Sign account for new envelopes. Super Admin manages your envelope allowance.</p>
                </div>
                @if($senderConfigured)
                    <form method="post" action="{{ tenant_route('admin.document-sign.zoho.connect') }}">
                        @csrf
                        <button class="sign-overview-action" type="submit">{{ $senderEmail ? 'Reconnect Zoho Sign' : 'Connect Zoho Sign' }}</button>
                    </form>
                @else
                    <p>Ask Super Admin to enable Zoho Sign connections.</p>
                @endif
            </div>
            @if(session('sender_error'))
                <p role="alert" class="p-3 text-red-700">{{ session('sender_error') }}</p>
            @elseif(session('sender_connected'))
                <p role="status" class="p-3 text-green-800">Zoho Sign connected successfully.</p>
            @endif
        </div>
    @elseif(!empty($signingCompany))
        <p class="mb-3 text-sm text-gray-600">Sending as <strong>{{ $signingCompany }}</strong> through Zoho Sign</p>
    @endif
    @if(!$zohoEnabled)
        <div class="rounded-xl border border-gray-200 bg-white p-5" role="status">
            Zoho Sign is unavailable for this workspace. Ask your administrator to check the connection.
        </div>
    @else
        @php($activeTab = request('tab') === 'applicants' && !$errors->clientSigning->any() ? 'applicants' : 'clients')
        <div class="sign-overview">
            <nav class="sign-overview-tabs" aria-label="Document categories">
                <a href="{{ tenant_route('admin.document-sign.index', ['tab' => 'clients']) }}" @if($activeTab === 'clients') aria-current="page" @endif>
                    <i class="fa fa-briefcase" aria-hidden="true"></i> Client Documents <span>{{ $clientDocuments->total() }}</span>
                </a>
                <a href="{{ tenant_route('admin.document-sign.index', ['tab' => 'applicants']) }}" @if($activeTab === 'applicants') aria-current="page" @endif>
                    <i class="fa fa-users" aria-hidden="true"></i> Applicant Documents <span>{{ $applications->total() }}</span>
                </a>
            </nav>
            @if($activeTab === 'clients')
                @include('admin.document-sign.clients')
            @else
                <section aria-labelledby="applicant-documents-title">
                    <header class="sign-overview-header">
                        <h2 id="applicant-documents-title">Applicant documents</h2>
                        <a class="sign-overview-action" href="{{ tenant_route('admin.job-applications.table') }}">Open Job Applications <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                    </header>
                    <p id="sign-profile-status" class="mx-5 my-3 text-sm text-slate-600" role="status" hidden></p>
                    @if(session('document_sign_candidate_removed'))
                        <p class="mx-5 my-3 rounded-lg bg-green-50 p-3 text-green-800" role="status">{{ session('document_sign_candidate_removed') }}</p>
                    @endif
                    @if($applications->isEmpty())
                        <div class="sign-overview-empty">
                            <i class="fa fa-file-text-o" aria-hidden="true"></i>
                            <h3>No applicants in Document Sign</h3>
                            <p>Open a candidate profile and select <strong>Add Sign Document</strong>.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="sign-overview-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Candidate</th>
                                        <th scope="col">Job</th>
                                        <th scope="col">Signing status</th>
                                        <th scope="col"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($applications as $application)
                                        @php($offer = $application->onboard)
                                        <tr>
                                            <td>
                                                <a class="rounded-sm text-blue-700 underline-offset-4 hover:underline focus-visible:underline"
                                                   data-sign-profile-url="{{ tenant_route('admin.job-applications.show', ['job_application' => $application->id]) }}"
                                                   href="{{ tenant_route('admin.job-applications.table', ['open' => $application->id, 'tab' => 'details']) }}">
                                                    {{ $application->full_name }}
                                                </a>
                                            </td>
                                            <td>{{ $application->job?->title ?? '—' }}</td>
                                            <td>
                                                @if($application->latestSigningDocument)
                                                    <span class="sign-overview-status" data-signing-watch="document-{{ $application->latestSigningDocument->id }}" data-signing-state="{{ $application->latestSigningDocument->zoho_sign_status }}" data-status="{{ $application->latestSigningDocument->zoho_sign_status }}">@include('admin.document-sign.status', ['offer' => $application->latestSigningDocument])</span>
                                                @elseif($offer?->zoho_sign_request_id)
                                                    <span class="sign-overview-status" data-signing-watch="offer-{{ $offer->id }}" data-signing-state="{{ $offer->zoho_sign_status }}" data-status="{{ $offer->zoho_sign_status }}">@include('admin.document-sign.status', ['offer' => $offer])</span>
                                                @else
                                                    <span class="sign-overview-status">Ready to upload</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="flex items-center gap-2">
                                                    @if($application->latestSigningDocument || $application->document_sign_added_at)
                                                        <a class="sign-overview-action" href="{{ tenant_route('admin.document-sign.prepare', ['id' => $application->id]) }}">
                                                            {{ $application->latestSigningDocument || !$user->cans('add_job_applications') ? 'View documents' : 'Upload PDF' }}<span class="sr-only"> for {{ $application->full_name }}</span>
                                                        </a>
                                                    @elseif($offer)
                                                        <a class="sign-overview-action" href="{{ tenant_route('admin.document-sign.show', ['id' => $offer->id]) }}">
                                                            View signing details<span class="sr-only"> for {{ $application->full_name }}</span>
                                                        </a>
                                                    @endif
                                                    @if($user->cans('add_job_applications'))
                                                        <form method="POST" action="{{ tenant_route('admin.document-sign.candidates.remove', ['id' => $application->id]) }}"
                                                              class="m-0" data-confirm-sign-removal="{{ $application->full_name }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="sign-overview-action sign-overview-remove" disabled
                                                                    aria-label="Remove {{ $application->full_name }} from Document Sign" title="Remove from Document Sign">
                                                                <span aria-hidden="true">×</span>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    @if($applications->hasPages())
                        <div class="sign-overview-pagination">{{ $applications->appends(['tab' => 'applicants'])->links() }}</div>
                    @endif
                </section>
            @endif
        </div>
    @endif
@endsection

@push('head-script')
    @include('admin.document-sign.overview-styles')
@endpush

@push('footer-script')
    <script>
        (function () {
            var status = document.getElementById('sign-profile-status');
            if (!status) return;

            var profileRequest;
            document.querySelectorAll('[data-sign-profile-url]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                    event.preventDefault();

                    if (profileRequest) profileRequest.abort();
                    status.hidden = true;

                    profileRequest = $.getJSON(link.dataset.signProfileUrl)
                        .done(function (response) {
                            if (response.status !== 'success' || !response.view) {
                                status.textContent = 'Could not open the candidate profile. Please try again.';
                                status.hidden = false;
                                return;
                            }

                            if (window.jaDisposeApplicantProfile) window.jaDisposeApplicantProfile();
                            $('#right-sidebar-content').html(response.view);
                            $('#right-sidebar').removeClass('translate-x-full').addClass('translate-x-0');
                            $('#right-sidebar-backdrop').removeClass('hidden').css('display', 'block');
                            if (window.initCandidateCalls) window.initCandidateCalls(document.getElementById('candidate-calls'));
                            status.hidden = true;
                        })
                        .fail(function (_request, reason) {
                            if (reason !== 'abort') {
                                status.textContent = 'Could not open the candidate profile. Please try again.';
                                status.hidden = false;
                            }
                        });
                });
            });
        })();

        document.querySelectorAll('form[data-confirm-sign-removal]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var question = 'Remove ' + form.dataset.confirmSignRemoval + ' from Document Sign?';

                if (typeof swal !== 'function') {
                    if (window.confirm(question)) form.submit();
                    return;
                }

                swal({
                    title: question,
                    text: 'Existing signing records will be kept.',
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, remove',
                    confirmButtonColor: '#b91c1c',
                    cancelButtonText: 'Cancel'
                }, function (confirmed) {
                    if (confirmed) form.submit();
                });
            });
            form.querySelector('button[type="submit"]').disabled = false;
        });
    </script>
@endpush

@push('footer-script')
    <script defer src="{{ asset('js/document-sign-status.js') }}?v={{ filemtime(public_path('js/document-sign-status.js')) }}"></script>
@endpush
