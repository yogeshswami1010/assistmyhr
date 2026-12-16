@if(($tenantFeatures['trustii'] ?? false) && !$application->trashed() && $user->cans('view_job_applications'))
    @php
        $trustii = app(\App\Services\Trustii::class);
        $trustiiReason = $trustii->unavailableReason($user);
    @endphp
    @if($trustiiReason)
        <a class="ja-pdf-btn" href="{{ tenant_route('admin.trustii.index') }}" title="{{ $trustiiReason }}">
            Trustii background check &middot; Setup &amp; access
        </a>
    @else
        @php
            $screening = \Illuminate\Support\Facades\DB::table('trustii_checks')->where([
                'tenant_id' => $trustii->tenantId(), 'application_id' => $application->id,
            ])->first();
        @endphp
        <div>
            <button type="button" class="ja-pdf-btn ja-pdf-btn-primary"
                data-url="{{ tenant_route('admin.job-applications.trustii', ['id' => $application->id]) }}"
                data-email="{{ $application->email }}" data-token="{{ csrf_token() }}"
                data-action="{{ $screening ? 'refresh' : 'invite' }}"
                @disabled($screening ? !$screening->inquiry_id : !$application->email)
                onclick="(async button => {
                    const data = button.dataset;
                    const message = button.nextElementSibling;
                    if (data.action === 'invite' && !confirm('Send the candidate name and email to Trustii and invite ' + data.email + ' for a background check? Confirm you have authorization to proceed.')) return;
                    button.disabled = true;
                    message.textContent = 'Contacting Trustii...';
                    try {
                        const response = await fetch(data.url, {
                            method: 'POST',
                            headers: {'Accept':'application/json', 'X-CSRF-TOKEN':data.token},
                            body: new URLSearchParams({action:data.action, email:data.email})
                        });
                        const result = await response.json();
                        if (!response.ok || !result.status) {
                            message.textContent = response.status === 500 ? 'Verify in Trustii before retrying.' : (result.message || 'Reopen the candidate and try again.');
                            return;
                        }
                        data.action = 'refresh';
                        button.textContent = 'Refresh Trustii';
                        message.textContent = result.status;
                    } catch {
                        message.textContent = 'Connection interrupted. Verify in Trustii before retrying.';
                    } finally {
                        button.disabled = false;
                    }
                })(this)">{{ $screening?->inquiry_id ? 'Refresh Trustii' : 'Trustii background check' }}</button>
            <span role="status">{{ $screening?->status ?? ($application->email ? '' : 'Email required') }}</span>
        </div>
    @endif
@endif
