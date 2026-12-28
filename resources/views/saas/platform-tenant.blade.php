@extends('saas.platform-layout')
@push('head-script')
<style>
.client-tabs{display:flex;gap:6px;overflow-x:auto;border-bottom:1px solid #e3e7ef;margin:22px 0 24px;padding:0 0 10px}
.client-tabs [role=tab]{background:transparent!important;color:#64748b!important;border:0!important;border-radius:10px;padding:12px 18px;white-space:nowrap;font-weight:600;cursor:pointer}
.client-tabs [role=tab][aria-selected=true]{background:#eaf1ff!important;color:#2563eb!important}
.client-tabs [role=tab]:focus-visible{outline:2px solid #2563eb;outline-offset:2px}
.client-panel[hidden]{display:none!important}.client-summary{display:flex;align-items:center;justify-content:space-between;gap:16px}.client-status{background:#eaf1ff;color:#2563eb;padding:7px 12px;border-radius:999px;font-size:12px;font-weight:600}
.client-panel code{display:block;background:#f6f8fc;border:1px solid #e3e7ef;border-radius:10px;padding:14px;overflow-wrap:anywhere;margin:14px 0}
</style>
<style>
.co-grid{display:grid;grid-template-columns:1.3fr 1fr;gap:22px}.co-grid .card,.co-login.card{border:1px solid #e2e8f0;box-shadow:none;margin:0 0 22px}.co-heading{display:flex;align-items:center;justify-content:space-between;gap:16px}.co-account .co-heading{justify-content:flex-start}.co-heading h2,.co-login h2{margin:0 0 6px;font-size:20px}.co-avatar{width:52px;height:52px;flex-shrink:0;background:#eff6ff;color:#2563eb;border-radius:15px;display:grid;place-items:center;font-size:24px;font-weight:700}.co-muted{color:#64748b;font-size:13px}.co-details{margin:24px 0 0}.co-details>div{display:flex;justify-content:space-between;gap:20px;padding:12px 0;border-top:1px solid #f1f5f9}.co-details dt{color:#64748b;font-size:13px}.co-details dd{margin:0;font-size:13px;font-weight:600;overflow-wrap:anywhere;text-align:right}.co-badge{display:inline-block;padding:5px 12px;border-radius:20px;background:#f1f5f9;color:#475569;font-size:12px;font-weight:600}.co-badge.active,.co-badge.trialing{background:#ecfdf5;color:#047857}.co-badge.suspended,.co-badge.expired,.co-badge.failed{background:#fff1f2;color:#be123c}.co-eyebrow{font-size:10px;letter-spacing:1.2px;color:#64748b;font-weight:700}.co-expiry{display:flex;flex-direction:column;gap:6px;border-top:1px solid #e2e8f0;padding:24px 0;margin-top:22px}.co-expiry strong{font-size:27px;color:#17233b}.co-usage{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px;margin-bottom:22px}.co-metric{display:flex;flex-direction:column;gap:10px;background:white;border:1px solid #e2e8f0;border-radius:16px;padding:22px}.co-metric strong{font-size:28px;color:#17233b}.co-footnote{font-size:11px;color:#94a3b8}.co-login p{margin:0 0 20px}.co-copy{display:flex;gap:12px;align-items:center}.co-copy .bs-f-input{flex:1;min-width:0;margin:0}.co-copy button{white-space:nowrap;margin:0}.co-login [role=status]{display:block;margin-top:10px}@media(max-width:1000px){.co-grid{grid-template-columns:1fr}.co-usage{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:550px){.co-usage{grid-template-columns:1fr}.co-copy{align-items:stretch;flex-direction:column}.co-details>div{flex-direction:column;gap:6px}.co-details dd{text-align:left}}
</style>
<style>

/* Feature permission rows */
.feature-permission-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 18px 0;
    border-bottom: 1px solid #e2e8f0;
}

.feature-permission-row strong {
    font-size: 15px;
    color: #17233b;
}

/* Toggle switch */
.feature-toggle {
    position: relative;
    display: inline-block;
    width: 48px;
    height: 26px;
    flex-shrink: 0;
}

.feature-toggle input {
    opacity: 0;
    width: 0;
    height: 0;
}

.feature-slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background: #cbd5e1;
    border-radius: 30px;
    transition: 0.25s;
}

.feature-slider:before {
    position: absolute;
    content: "";
    width: 20px;
    height: 20px;
    left: 3px;
    bottom: 3px;
    background: white;
    border-radius: 50%;
    transition: 0.25s;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}

.feature-toggle input:checked + .feature-slider {
    background: #2563eb;
}

.feature-toggle input:checked + .feature-slider:before {
    transform: translateX(22px);
}

.feature-toggle input:focus-visible + .feature-slider {
    outline: 2px solid #2563eb;
    outline-offset: 3px;
}
.signing-allowance { margin-top: 20px; }
.signing-allowance-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-block: 16px; }
.signing-allowance-summary { padding: 18px; border: 1px solid #dbe4f3; border-radius: 12px; background: #f5f8ff; color: #243653; }
.signing-allowance-summary h3 { margin: 0; font-size: 15px; overflow-wrap: anywhere; }
.signing-allowance-count { display: block; margin-block: 6px 2px; font-size: 30px; line-height: 1.15; color: #174bb3; font-variant-numeric: tabular-nums; }
.signing-allowance-summary dl { display: flex; flex-wrap: wrap; gap: 12px 24px; margin: 14px 0 0; padding-top: 12px; border-top: 1px solid #dbe4f3; }
.signing-allowance-summary dt { font-size: 13px; }
.signing-allowance-summary dd { margin: 3px 0 0; font-weight: 700; }
.signing-allowance-note { font-size: 14px; color: #526079; }
.signing-allowance-setup { padding: 12px 16px; border-radius: 8px; background: #f2f5fa; color: #243653; }
@media (max-width: 680px) { .signing-allowance-grid { grid-template-columns: minmax(0, 1fr); } }
.client-smtp-toolbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px 24px; padding-block: 12px 18px; margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; }
.client-smtp-toolbar p, .client-smtp-toolbar form, .client-smtp-toolbar form button { margin: 0; }
.client-smtp-toolbar p + p { margin-top: 4px; }
</style>
@endpush
@section('platform-content')
<div style="display:flex;justify-content:flex-end;margin-bottom:16px">@include('saas.client-access-button', ['tenant' => $tenant])</div>
<div class="client-summary"><p class="muted">Manage {{ $tenant->name }}'s account, subscription and communication services.</p><span class="client-status">{{ ucfirst($tenant->status) }}</span></div>
<nav class="client-tabs" role="tablist" aria-label="Client details">
<button type="button" role="tab" id="client-tab-overview" aria-controls="client-panel-overview" aria-selected="true" data-client-tab="overview" tabindex="0">Overview</button>
<button type="button" role="tab" id="client-tab-subscription" aria-controls="client-panel-subscription" aria-selected="false" data-client-tab="subscription" tabindex="-1">Subscription & Plan</button>
<button type="button" role="tab" id="client-tab-telephony" aria-controls="client-panel-telephony" aria-selected="false" data-client-tab="telephony" tabindex="-1">Calling & SMS</button>
<button type="button" role="tab" id="client-tab-smtp" aria-controls="client-panel-smtp" aria-selected="false" data-client-tab="smtp" tabindex="-1">Email SMTP</button>
<button type="button" role="tab" id="client-tab-imap" aria-controls="client-panel-imap" aria-selected="false" data-client-tab="imap" tabindex="-1">IMAP Inbox</button>
<button type="button" role="tab" id="client-tab-outlook" aria-controls="client-panel-outlook" aria-selected="false" data-client-tab="outlook" tabindex="-1">Outlook Inbox</button>
<button type="button" role="tab" id="client-tab-history" aria-controls="client-panel-history" aria-selected="false" data-client-tab="history" tabindex="-1">History</button>
<button type="button" role="tab" id="client-tab-account" aria-controls="client-panel-account" aria-selected="false" data-client-tab="account" tabindex="-1">Account Controls</button>
<button type="button"
    role="tab"
    id="client-tab-features"
    aria-controls="client-panel-features"
    aria-selected="false"
    data-client-tab="features"
    tabindex="-1">
    Feature Access
</button>
</nav>
<section class="client-panel" role="tabpanel" id="client-panel-overview" aria-labelledby="client-tab-overview">
@php($currentPlan = $tenant->subscription?->plan)
<div class="co-grid">
<div class="card co-account"><div class="co-heading"><span class="co-avatar" aria-hidden="true">{{ mb_substr($tenant->name,0,1) }}</span><div><h2>{{ $tenant->name }}</h2><span class="co-muted">Client account</span></div></div><dl class="co-details"><div><dt>Owner email</dt><dd>{{ $tenant->owner_email }}<br><span class="co-badge {{ $tenant->owner_email_verified ? 'active' : '' }}" style="margin-top:6px">{{ $tenant->owner_email_verified === null ? 'Verification unavailable' : ($tenant->owner_email_verified ? 'Email verified' : 'Email not verified') }}</span></dd></div><div><dt>Workspace</dt><dd>{{ $tenant->slug }}</dd></div><div><dt>Team type</dt><dd>{{ \App\Saas\Tenant::WORKSPACE_CATEGORIES[$tenant->workspace_category] ?? 'Not specified' }}</dd></div><div><dt>Package</dt><dd>{{ ucfirst($tenant->package_tier ?? \App\Saas\Tenant::DEFAULT_PACKAGE) }}</dd></div><div><dt>Database name</dt><dd>{{ $tenant->database_name ?: 'Not assigned' }}</dd></div><div><dt>Created</dt><dd>{{ $tenant->created_at?->format('d M Y') ?? 'Unavailable' }}</dd></div><div><dt>Account status</dt><dd><span class="co-badge {{ $tenant->status }}">{{ ucfirst($tenant->status) }}</span></dd></div></dl></div>
<div class="card co-subscription"><div class="co-heading"><div><span class="co-eyebrow">CURRENT SUBSCRIPTION</span><h2>{{ $tenant->subscription?->status === 'trialing' ? '30-day free trial · 3 users' : ($currentPlan?->name ?? 'Unavailable') }}</h2></div><span class="co-badge {{ $tenant->subscription?->status }}">{{ ucfirst($tenant->subscription?->status ?? 'Unavailable') }}</span></div><div class="co-expiry"><span class="co-muted">Subscription expiry</span><strong>{{ $tenant->subscription?->expires_at?->format('d M Y') ?? 'No expiry' }}</strong>@if($tenant->subscription?->expires_at)<small class="co-muted">{{ $tenant->subscription->expires_at->format('H:i') }} UTC</small>@endif</div><button type="button" class="secondary" onclick="document.getElementById('client-tab-subscription').click()">Manage subscription &rarr;</button></div>
</div>
@if($usage)
<div class="co-usage">@foreach([['Team members',$usage['users'],'users'],['Jobs',$usage['jobs'],'jobs'],['Candidates',$usage['candidates'],'candidates'],['Local storage',number_format($usage['storage_bytes']/1048576,1).' MB','storage']] as $metric)<div class="co-metric"><span class="co-muted">{{ $metric[0] }}</span><strong>{{ $metric[1] }}</strong><span class="co-footnote">{{ $metric[2]==='storage' ? 'Uploaded local files' : 'Workspace total' }}</span></div>@endforeach</div>
@else<div class="notice error">Usage could not be loaded. Check the workspace database configuration.</div>@endif
<div class="card co-login"><div><h2>Client login link</h2><p class="co-muted">Share this link with the client to access their workspace.</p></div><div class="co-copy"><input id="client-login-link" class="bs-f-input" aria-label="Client login URL" readonly value="{{ route('saas.workspace',$tenant->slug) }}"><button type="button" id="copy-client-login">Copy link</button></div><span id="copy-client-status" class="co-muted" role="status" aria-live="polite"></span></div>
</section>

<section class="client-panel" role="tabpanel" id="client-panel-subscription" aria-labelledby="client-tab-subscription" hidden>@if($tenant->subscription)<div class="grid"><div class="card"><h2>Extend subscription manually</h2><p class="muted">Leave days and expiry blank to renew for the selected plan duration. You can also add custom days or set a later expiry. Renewals start from the current expiry, or today if expired.</p><form method="post" action="{{ route('superadmin.tenants.extend', $tenant) }}">@csrf<input type="hidden" name="client_tab" value="subscription"><label class="bs-set-lbl">Add days</label><input class="bs-f-input" name="days" type="number" min="1" max="3650" value="{{ old('days') }}"><label class="bs-set-lbl">Or set expiry date</label><input class="bs-f-input" name="expires_at" type="date" value="{{ old('expires_at') }}"><label class="bs-set-lbl">Optional plan change</label><select class="bs-f-sel" name="plan_id"><option data-included="{{ $tenant->subscription->plan?->package() ? max($tenant->subscription->seat_count, $tenant->subscription->plan->max_users) : '' }}" value="">Keep current plan</option>@foreach($plans as $plan)<option data-included="{{ $plan->package() ? $plan->max_users : '' }}" value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->durationDays() }} days)</option>@endforeach</select><label class="bs-set-lbl">Approved user seats (including owner)</label><input class="bs-f-input" name="seat_count" type="number" min="1" max="100000" required value="{{ old('seat_count', $tenant->subscription->seat_count ?? 3) }}"><label class="bs-set-lbl">Reason</label><textarea class="bs-f-textarea" name="reason" required maxlength="1000"></textarea><button>Extend subscription</button></form></div>
<div class="card"><h2>Change plan</h2><p class="muted">Changing packages preserves status and expiry. Use Extend to activate or renew. Account packages use their included seats.</p><form method="post" action="{{ route('superadmin.tenants.plan', $tenant) }}">@csrf<input type="hidden" name="client_tab" value="subscription"><label class="bs-set-lbl">Plan</label><select class="bs-f-sel" name="plan_id" required>@foreach($plans as $plan)<option data-included="{{ $plan->package() ? $plan->max_users : '' }}" value="{{ $plan->id }}" @selected($tenant->subscription->plan_id === $plan->id)>{{ $plan->name }} ({{ $plan->durationDays() }} days)</option>@endforeach</select><label class="bs-set-lbl">Approved user seats (including owner)</label><input class="bs-f-input" name="seat_count" type="number" min="1" max="100000" required value="{{ old('seat_count', $tenant->subscription->seat_count ?? 3) }}"><label class="bs-set-lbl">Reason</label><textarea class="bs-f-textarea" name="reason" required maxlength="1000"></textarea><button>Update plan</button></form></div></div>@endif
</section>
<section class="client-panel" role="tabpanel" id="client-panel-telephony" aria-labelledby="client-tab-telephony" hidden>@php($telephony = json_decode(\App\Saas\PlatformSetting::valueFor('telephony.'.$tenant->id, '{}'), true) ?: [])
<div class="card"><h2>Client calling and SMS</h2>
@if(!\App\Saas\PlatformSetting::valueFor('telnyx_api_key'))
<div class="notice error">No platform Telnyx API key is saved. <a href="{{ route('superadmin.settings') }}">Add the API key in Calling and SMS provider</a>, then enable features and assign this client's numbers below.</div>
@else
<p class="muted">Platform Telnyx API key: Saved. This confirms a key is stored; it does not test Telnyx authentication or delivery.</p>
@endif
<dl class="co-details" style="margin:0 0 20px"><div><dt>Browser calling</dt><dd>{{ !empty($telephony['calls_enabled']) ? 'Enabled' : 'Disabled' }}</dd></div><div><dt>Calling number</dt><dd>{{ $telephony['voice_number'] ?? 'Not assigned' }}</dd></div><div><dt>SIP connection ID</dt><dd>{{ $telephony['connection_id'] ?? 'Not assigned' }}</dd></div><div><dt>Candidate SMS</dt><dd>{{ !empty($telephony['sms_enabled']) ? 'Enabled' : 'Disabled' }}</dd></div><div><dt>SMS sender number</dt><dd>{{ $telephony['sms_number'] ?? 'Not assigned' }}</dd></div></dl>
<form method="post" action="{{ route('superadmin.tenants.telephony',$tenant) }}">@csrf<input type="hidden" name="client_tab" value="telephony">
<label class="bs-set-lbl">Browser calling</label><select class="bs-f-sel" name="calls_enabled"><option value="0">Disabled</option><option value="1" @selected(!empty($telephony['calls_enabled']))>Enabled</option></select>
<label class="bs-set-lbl">SIP connection ID</label><input class="bs-f-input" name="connection_id" value="{{ $telephony['connection_id'] ?? '' }}">
<p class="muted">Use a credential-based SIP connection with an outbound voice profile in Telnyx. A Voice API application ID is not a SIP connection ID.</p>
<label class="bs-set-lbl">Calling number</label><input class="bs-f-input" name="voice_number" placeholder="+14165551234" value="{{ $telephony['voice_number'] ?? '' }}">
<label class="bs-set-lbl">Candidate SMS</label><select class="bs-f-sel" name="sms_enabled"><option value="0">Disabled</option><option value="1" @selected(!empty($telephony['sms_enabled']))>Enabled</option></select>
<label class="bs-set-lbl">SMS sender number</label><input class="bs-f-input" name="sms_number" placeholder="+14165551234" value="{{ $telephony['sms_number'] ?? '' }}">
<p class="muted">Assign a dedicated SMS number to each client. In Telnyx, assign this purchased number to a Messaging Profile. Set that profile's inbound SMS webhook to this URL. Replies route automatically using this client's assigned SMS number:</p><code>{{ route('telnyx-webhook') }}</code>
@if(!\App\Saas\PlatformSetting::valueFor('telnyx_public_key'))<p style="color:#b45309">Incoming replies also require the webhook public key in Super Admin Settings.</p>@endif
<button>Save client calling and SMS</button></form></div>
</section>
<section class="client-panel" role="tabpanel" id="client-panel-smtp" aria-labelledby="client-tab-smtp" hidden>
<div class="card"><h2>Email SMTP</h2><p class="muted">Manage outgoing email for this client. Clients cannot view or change these settings.</p>
@if($clientSmtp !== null)
<div class="client-smtp-toolbar">
    <div>
        <p><strong>{{ $smtpMode === 'platform' ? 'Platform SMTP' : 'Custom SMTP' }}</strong> is active.</p>
        @if($smtpMode === 'custom')
            <p class="muted">{{ !empty($clientSmtp['verified']) ? 'Custom connection verified' : 'Custom connection not verified' }}</p>
        @endif
    </div>
    @if($smtpMode === 'custom')
        <form method="post" action="{{ route('superadmin.tenants.smtp', $tenant) }}"
              onsubmit="return window.confirm('Switch to Platform SMTP? Outgoing mail will use the platform sender. Your saved custom SMTP settings and password will be kept.');">
            @csrf
            <input type="hidden" name="client_tab" value="smtp">
            <button type="submit" name="smtp_mode" value="platform" class="secondary">Use platform SMTP</button>
        </form>
    @endif
</div>
@if($smtpMode === 'platform')
<label class="bs-set-lbl" for="platform-sender-email">Assigned default sender email</label>
<input class="bs-f-input" id="platform-sender-email" type="text" value="{{ $platformSenderEmail ?: 'Not configured' }}" readonly>
<label class="bs-set-lbl" for="platform-reply-email">Workspace reply email</label>
<input class="bs-f-input" id="platform-reply-email" type="text" value="{{ $tenant->platformReplyAddress() ?? 'No workspace reply address assigned' }}" readonly>
<p class="muted">Recipients reply to the workspace email. ATS imports replies from the platform inbox when they match an existing conversation.</p>
@endif
<h3>Custom SMTP settings</h3>
<form method="post" action="{{ route('superadmin.tenants.smtp', $tenant) }}" autocomplete="off">@csrf
<input type="hidden" name="client_tab" value="smtp">
<label class="bs-set-lbl" for="mail_host">SMTP host</label><input class="bs-f-input" id="mail_host" name="mail_host" type="text" value="{{ old('mail_host', $clientSmtp['mail_host'] ?? '') }}" required>
<label class="bs-set-lbl" for="mail_port">Port</label><input class="bs-f-input" id="mail_port" name="mail_port" type="number" value="{{ old('mail_port', $clientSmtp['mail_port'] ?? '') }}" required>
<label class="bs-set-lbl" for="mail_username">Username</label><input class="bs-f-input" id="mail_username" name="mail_username" type="text" value="{{ old('mail_username', $clientSmtp['mail_username'] ?? '') }}" >
<label class="bs-set-lbl" for="mail_from_name">Sender name</label><input class="bs-f-input" id="mail_from_name" name="mail_from_name" type="text" value="{{ old('mail_from_name', $clientSmtp['mail_from_name'] ?? '') }}" required>
<label class="bs-set-lbl" for="mail_from_email">Sender email</label><input class="bs-f-input" id="mail_from_email" name="mail_from_email" type="email" value="{{ old('mail_from_email', $clientSmtp['mail_from_email'] ?? '') }}" required>
<label class="bs-set-lbl" for="mail_encryption">Encryption</label><select class="bs-f-sel" id="mail_encryption" name="mail_encryption">@foreach(['tls' => 'STARTTLS', 'ssl' => 'SSL / TLS', 'none' => 'None'] as $value => $label)<option value="{{ $value }}" @selected(old('mail_encryption', $clientSmtp['mail_encryption'] ?? 'tls') === $value)>{{ $label }}</option>@endforeach</select>
<label class="bs-set-lbl" for="mail_password">Password</label><input class="bs-f-input" type="password" id="mail_password" name="mail_password" autocomplete="new-password" maxlength="8192" placeholder="Leave blank to keep the saved password">
<button type="submit" name="smtp_mode" value="custom">Save &amp; verify custom SMTP</button></form>
@else<p class="muted">Email settings are unavailable for this workspace.</p>@endif
</div></section>
<section class="client-panel" role="tabpanel" id="client-panel-imap" aria-labelledby="client-tab-imap" hidden>
<div class="card"><h2>Gmail, Zoho or other IMAP inbox</h2>
<p class="muted">Configure this client's incoming candidate replies. The connection uses the username and password saved under Email SMTP. Enable IMAP access on the mailbox.</p>
@if(!in_array($tenant->status, ['failed', 'provisioning']))
<form method="post" action="{{ route('superadmin.tenants.imap', $tenant) }}">@csrf
<input type="hidden" name="client_tab" value="imap">
<label class="bs-set-lbl" for="imap_host">IMAP host</label>
<input class="bs-f-input" id="imap_host" name="imap_host" maxlength="253" value="{{ old('imap_host', $clientImap?->imap_host) }}" placeholder="imap.example.com" autocomplete="off">
<p class="muted">Leave blank for automatic Gmail / Zoho detection. Outlook requires Microsoft sign-in under Outlook Inbox.</p>
<label class="bs-set-lbl" for="imap_port">IMAP TLS port</label>
<input class="bs-f-input" id="imap_port" name="imap_port" type="number" min="1" max="65535" required value="{{ old('imap_port', $clientImap?->imap_port ?? 993) }}">
<p class="muted">Replies sync while the server scheduler is running and PHP IMAP is installed. A connected Outlook inbox takes priority over IMAP.</p>
<button type="submit">Save inbox settings</button>
</form>
@else<p class="muted">Repair this workspace before configuring email.</p>@endif
</div></section>
<section class="client-panel" role="tabpanel" id="client-panel-outlook" aria-labelledby="client-tab-outlook" hidden>
@include('saas.platform-microsoft-inbox')
</section>
<section class="client-panel" role="tabpanel" id="client-panel-history" aria-labelledby="client-tab-history" hidden>
    @include('saas.platform-subscription-payments')
    <div class="card"><h2>Audit history</h2>@include('saas.audit', ['logs'=>$logs])</div>
</section>
<section class="client-panel" role="tabpanel" id="client-panel-account" aria-labelledby="client-tab-account" hidden>@if(!in_array($tenant->status,['failed','provisioning']))<div class="grid"><div class="card"><h2>Workspace access</h2><form method="post" action="{{ route('superadmin.tenants.update', $tenant) }}">@csrf<input type="hidden" name="client_tab" value="account"> @method('PUT')<label class="bs-set-lbl">Status</label><select class="bs-f-sel" name="status"><option value="active" @selected($tenant->status==='active')>Active</option><option value="suspended" @selected($tenant->status==='suspended')>Suspended</option></select><label class="bs-set-lbl">Reason</label><textarea class="bs-f-textarea" name="reason" required maxlength="1000"></textarea><button>Update access</button></form></div><div class="card"><h2>Approve owner email</h2><p class="muted">Use only after independently confirming the owner's identity if email delivery is unavailable.</p><form method="post" action="{{ route('superadmin.tenants.verify-owner',$tenant) }}">@csrf<input type="hidden" name="client_tab" value="account"><label class="bs-set-lbl">Verification reason</label><textarea class="bs-f-textarea" name="reason" required maxlength="1000"></textarea><button class="secondary">Approve owner email</button></form></div></div>@endif
@if($tenant->slug !== 'main' && $tenant->status !== 'provisioning')
<div class="card" style="border-color:#fecdd3"><h2 style="color:#be123c">Delete client</h2><p class="muted">Remove this client from the platform and revoke their login and Jobs API access. The client database and uploaded files remain on the server for recovery. This action removes the subscription and cannot be undone from this page.</p><form method="post" action="{{ route('superadmin.tenants.destroy',$tenant) }}" onsubmit="return window.confirm('Delete this client and revoke their access? The database and files will be retained for recovery.');">@csrf<input type="hidden" name="client_tab" value="account"> @method('DELETE')<button type="submit" style="background:#be123c">Delete client</button></form></div>
@endif
</section>


<section class="client-panel"
    role="tabpanel"
    id="client-panel-features"
    aria-labelledby="client-tab-features"
    hidden>

    <div class="card">

        <p class="muted"><a href="{{ route('superadmin.settings') }}#trustii">Manage shared Trustii account</a> for all clients using background checks.</p>
        <h2>Client Feature Permissions</h2>
        @if(session('status'))
    <div class="notice success">
        {{ session('status') }}
    </div>
@endif

@if($errors->any())
    <div class="notice error">
        <strong>Please correct the following errors:</strong>

        <ul style="margin:8px 0 0;padding-left:20px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

        <form method="POST"
            action="{{ route('superadmin.tenants.features', $tenant) }}">

            @csrf

            <input type="hidden" name="client_tab" value="features">

            @foreach($featureDefinitions as $key => $feature)

                <div class="feature-permission-row">

                    <strong>{{ $feature['name'] }}</strong>

                    <label class="feature-toggle">

                        <input type="hidden"
                            name="features[{{ $key }}]"
                            value="0">

                        <input type="checkbox"
                            name="features[{{ $key }}]"
                            aria-label="{{ $feature['name'] }}"
                            value="1"
                            @checked(old('features.'.$key, $tenantFeatures[$key] ?? false))>

                        <span class="feature-slider"></span>

                    </label>

                </div>

            @endforeach

            <button type="submit" style="margin-top:20px">
                Save Permissions
            </button>

        </form>

    </div>

    @if(isset($signingSenderReady) && $signingSenderReady)
        <div class="card signing-allowance">
            <h2>Zoho Sign sender</h2>
            <p class="signing-allowance-note">
                @if($signingSenderEmail)
                    Connected as <strong>{{ $signingSenderEmail }}</strong>. Use the same Zoho user to renew credentials.
                @else
                    This workspace currently uses the shared sender. Connect a dedicated user from your Zoho Sign organization.
                @endif
            </p>
            <p class="signing-allowance-note">Set the Zoho user's display name to <strong>{{ $tenant->name }}</strong>. New envelope titles will include this company name. The envelope allowance stays the same.</p>
            <form method="post" action="{{ route('superadmin.tenants.signing-sender', $tenant) }}" autocomplete="off">
                @csrf
                <input type="hidden" name="client_tab" value="features">
                <div class="signing-allowance-grid">
                    <div>
                        <label class="bs-set-lbl" for="zoho-email">Zoho user email</label>
                        <input class="bs-f-input" id="zoho-email" name="zoho_sender_email" type="email" required value="{{ $signingSenderEmail }}">
                    </div>
                    <div>
                        <label class="bs-set-lbl" for="zoho-token">Individual refresh token</label>
                        <input class="bs-f-input" id="zoho-token" name="zoho_refresh_token" type="password" autocomplete="new-password" required>
                    </div>
                </div>
                <details>
                    <summary style="cursor:pointer;color:#245bd6">How do I create a refresh token?</summary>
                    <ol style="list-style:decimal;padding-left:1.5rem;line-height:1.65">
                        <li>Sign in to the <a href="https://api-console.zoho.com/" target="_blank" rel="noopener noreferrer"><u>Zoho API Console</u></a> with the sender email above. Open or create a <strong>Self Client</strong>.</li>
                        <li>Under <strong>Generate Code</strong>, paste these scopes, choose a duration, enter a description and click <strong>Create</strong>.
                            <code style="display:block;overflow-wrap:anywhere;user-select:all">AaaServer.profile.READ,ZohoSign.documents.CREATE,ZohoSign.documents.READ,ZohoSign.documents.UPDATE</code>
                        </li>
                        <li>Before the code expires, follow <a href="https://www.zoho.com/developer/oauth/self-client/authorization-code-flow.html" target="_blank" rel="noopener noreferrer"><u>Zoho’s token exchange instructions (step 2)</u></a>. Use the same Self Client’s ID and secret and the Zoho Accounts server for your region.</li>
                        <li>Paste only the returned <code>refresh_token</code> above. The temporary code and <code>access_token</code> won’t work here. Check the OAuth client below, then select <strong>Verify and save sender</strong>.</li>
                    </ol>
                </details>
                <p class="signing-allowance-note">An OAuth client is the app registered with Zoho. If the token was created with AssistMyHR’s configured app, leave both fields below blank. If you created a new Self Client or used another app, enter its ID and secret below.</p>
                <details>
                    <summary style="cursor:pointer">Use a different OAuth client (optional)</summary>
                    <label class="bs-set-lbl" for="zoho-id">Client ID</label>
                    <input class="bs-f-input" id="zoho-id" name="zoho_client_id">
                    <label class="bs-set-lbl" for="zoho-secret">Client secret</label>
                    <input class="bs-f-input" id="zoho-secret" name="zoho_client_secret" type="password" autocomplete="new-password">
                </details>
                <p class="signing-allowance-note">Verification checks the sender email without sending any documents.</p>
                <button type="submit">Verify and save sender</button>
            </form>
        </div>
    @endif

    @if($signingCredits !== null)
        <div class="card signing-allowance">
            <h2>Document Sign envelopes</h2>
            <p class="signing-allowance-note">These counts come from the allowance entered in ATS. Check Zoho Sign for your purchased credit balance.</p>
            @if($signingCredits['capacity'] === null)
                <p class="signing-allowance-setup">No shared allowance has been set. Enter your total and this client's allocation below to enable limits for all clients.</p>
            @endif
            <div class="signing-allowance-grid">
                <section class="signing-allowance-summary">
                    <h3>Shared pool</h3>
                    <strong class="signing-allowance-count">{{ $signingCredits['poolRemaining'] === null ? 'Not set' : number_format($signingCredits['poolRemaining']) }}</strong>
                    <span>{{ $signingCredits['capacity'] === null ? 'Shared envelope allowance' : 'Envelopes remaining out of '.number_format($signingCredits['capacity']) }}</span>
                    @if($signingCredits['capacity'] !== null)
                        <dl>
                            <div><dt>Used</dt><dd>{{ number_format($signingCredits['poolUsed']) }}</dd></div>
                            <div><dt>Reserved</dt><dd>{{ number_format($signingCredits['poolReserved']) }}</dd></div>
                            <div><dt>Free to allocate</dt><dd>{{ number_format($signingCredits['unallocated']) }}</dd></div>
                        </dl>
                    @endif
                </section>
                <section class="signing-allowance-summary">
                    <h3>{{ $tenant->name }}</h3>
                    <strong class="signing-allowance-count">{{ $signingCredits['capacity'] === null ? 'Not set' : number_format($signingCredits['remaining']) }}</strong>
                    <span>{{ $signingCredits['capacity'] === null ? 'Client envelope allocation' : 'Envelopes available out of '.number_format($signingCredits['allocated']) }}</span>
                    @if($signingCredits['capacity'] !== null)
                        <dl>
                            <div><dt>Used</dt><dd>{{ number_format($signingCredits['used']) }}</dd></div>
                            <div><dt>Reserved</dt><dd>{{ number_format($signingCredits['reserved']) }}</dd></div>
                        </dl>
                    @endif
                </section>
            </div>
            <form method="post" action="{{ route('superadmin.tenants.signing-credits', $tenant) }}">
                @csrf
                <input type="hidden" name="client_tab" value="features">
                <div class="signing-allowance-grid">
                    <div>
                        <label class="bs-set-lbl" for="sign-credit-capacity">Total envelopes for all clients</label>
                        <input class="bs-f-input" id="sign-credit-capacity" name="capacity" type="number" min="0" max="1000000000" required value="{{ old('capacity', $signingCredits['capacity']) }}" placeholder="e.g. 50">
                    </div>
                    <div>
                        <label class="bs-set-lbl" for="sign-credit-allocation">Envelopes allocated to this client</label>
                        <input class="bs-f-input" id="sign-credit-allocation" name="allocation" type="number" min="0" max="1000000000" required value="{{ old('allocation', $signingCredits['allocated']) }}">
                    </div>
                </div>
                <button type="submit">Save allowance</button>
            </form>
            <p class="signing-allowance-note">Opening the Zoho editor reserves one envelope. It counts as used once the document is sent.</p>
        </div>
    @endif

</section>

<script>
(function () {

    // Copy client login link
    var copyButton = document.getElementById('copy-client-login');

    if (copyButton) {
        copyButton.addEventListener('click', async function () {

            var input = document.getElementById('client-login-link');
            var status = document.getElementById('copy-client-status');

            if (!input || !status) return;

            try {
                await navigator.clipboard.writeText(input.value);
                status.textContent = 'Login link copied.';
            } catch (e) {
                input.focus();
                input.select();
                status.textContent = 'Select and copy the login link.';
            }
        });
    }

    // Client detail tabs
    var tabs = Array.from(
        document.querySelectorAll('[data-client-tab]')
    );

    var storageKey = 'client-detail-tab:' + window.location.pathname;

    function selectTab(name, focus) {

        // Default tab
        if (!tabs.some(function (tab) {
            return tab.dataset.clientTab === name;
        })) {
            name = 'overview';
        }

        tabs.forEach(function (tab) {

            var selected = tab.dataset.clientTab === name;

            tab.setAttribute(
                'aria-selected',
                selected ? 'true' : 'false'
            );

            tab.tabIndex = selected ? 0 : -1;

            var panelId = tab.getAttribute('aria-controls');
            var panel = document.getElementById(panelId);

            if (panel) {
                panel.hidden = !selected;
            }

            if (selected && focus) {
                tab.focus();
            }
        });

        // Remember selected tab
        try {
            sessionStorage.setItem(storageKey, name);
        } catch (e) {}
    }

    // Tab click and keyboard navigation
    tabs.forEach(function (tab, index) {

        tab.addEventListener('click', function () {
            selectTab(tab.dataset.clientTab, false);
        });

        tab.addEventListener('keydown', function (event) {

            var next = index;

            if (event.key === 'ArrowRight') {
                next = (index + 1) % tabs.length;
            }
            else if (event.key === 'ArrowLeft') {
                next = (index + tabs.length - 1) % tabs.length;
            }
            else if (event.key === 'Home') {
                next = 0;
            }
            else if (event.key === 'End') {
                next = tabs.length - 1;
            }
            else {
                return;
            }

            event.preventDefault();

            selectTab(tabs[next].dataset.clientTab, true);
        });
    });

    // Restore previously selected tab
    var initial = @json(request()->has('payments_page') ? 'history' : old('client_tab', session('client_tab')));

    if (!initial) {
        try {
            initial = sessionStorage.getItem(storageKey);
        } catch (e) {}
    }

    selectTab(initial || 'overview', false);

})();
</script>
@endsection

@push('footer-script')
<script>
document.querySelectorAll('#client-panel-subscription select[name="plan_id"]').forEach(select => {
    const seats = select.form.elements.seat_count;
    const initial = seats.value;
    function syncSeats() {
        const included = select.selectedOptions[0]?.dataset.included;
        seats.readOnly = !!included;
        seats.value = included || initial;
    }
    select.addEventListener('change', syncSeats);
    syncSeats();
});
</script>
@endpush
