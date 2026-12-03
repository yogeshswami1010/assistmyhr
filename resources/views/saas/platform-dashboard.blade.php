@extends('saas.platform-layout')
@push('head-script')
@include('saas.enquiry-styles')
<style>
.pd-toolbar{display:flex;justify-content:space-between;align-items:center;gap:18px;padding-bottom:22px}.pd-toolbar h2{margin:0}.pd-search{width:300px;max-width:100%;border:1px solid #e2e8f0;border-radius:12px;padding:12px 16px;background:#f8fafc}.pd-client{display:flex;align-items:center;gap:12px}.pd-avatar{width:40px;height:40px;flex-shrink:0;display:grid;place-items:center;background:#eff6ff;color:#2563eb;border-radius:12px;font-weight:700}.pd-badge{display:inline-block;border-radius:20px;padding:5px 12px;background:#f1f5f9;color:#475569;font-size:12px;font-weight:600}.pd-badge.active{background:#ecfdf5;color:#047857}.pd-badge.suspended,.pd-badge.failed{background:#fff1f2;color:#be123c}.pd-expired{background:#fff1f2;color:#be123c;margin-left:8px;vertical-align:middle}.pd-plan{background:#eff6ff;color:#2563eb}.pd-open{font-weight:600;white-space:nowrap}.pd-clients small{color:#94a3b8}.pd-clients.card{box-shadow:none;border:1px solid #e2e8f0}.pd-clients td{vertical-align:middle}.pd-clients [hidden]{display:none!important}@media(max-width:600px){.pd-toolbar{align-items:flex-start;flex-direction:column}.pd-search{width:100%}}
.pd-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; margin-bottom:22px; }
.pd-stat { display:flex; align-items:center; gap:14px; min-width:0; padding:20px; background:#fff; border:1px solid #e2e8f0; border-radius:16px; }
.pd-stat:first-child { background:#112240; border-color:#112240; }
.pd-stat:first-child .pd-value { color:#fff; }
.pd-stat:first-child .pd-label { color:#d4e0f4; }
.pd-icon { display:grid; place-items:center; width:42px; height:42px; border-radius:12px; flex:none; color:#1d4ed8; background:#eff6ff; }
.pd-icon svg { width:21px; height:21px; stroke:currentColor; stroke-width:1.75; stroke-linecap:round; stroke-linejoin:round; }
.pd-stat:first-child .pd-icon { background:#263c60; color:#fff; }
.pd-stat.is-positive .pd-icon { color:#047857; background:#ecfdf5; }
.pd-stat.is-warning .pd-icon { color:#be123c; background:#fff1f2; }
.pd-value { display:block; color:#17233b; font-size:28px; line-height:1.15; font-weight:750; font-variant-numeric:tabular-nums; }
.pd-label { display:block; margin-top:4px; color:#475569; font-size:13px; font-weight:600; }
.pd-panels { display:grid; grid-template-columns:minmax(0,1.2fr) minmax(0,1fr); gap:18px; align-items:start; }
.pd-panel { min-width:0; }
.pd-panel-header { display:flex; justify-content:space-between; align-items:baseline; flex-wrap:wrap; gap:8px 16px; margin-bottom:16px; }
.pd-panel-header h2 { margin:0; }
.pd-panel-header a { font-weight:600; }
.pd-panel .pd-meta { display:block; margin-top:4px; color:#64748b; font-size:12px; overflow-wrap:anywhere; }
.pd-overview-list { list-style:none; padding:0; margin:0; }
.pd-overview-list li { padding:12px 0; border-top:1px solid #e2e8f0; }
#clients { scroll-margin-top:80px; }
@media(max-width:1050px) { .pd-summary { grid-template-columns:repeat(2,minmax(0,1fr)); } .pd-panels { grid-template-columns:minmax(0,1fr); } }
@media(max-width:460px) { .pd-summary { gap:8px; } .pd-stat { padding:12px 10px; gap:8px; } .pd-icon { width:28px; height:28px; } .pd-icon svg { width:16px; height:16px; } .pd-value { font-size:22px; } .pd-label { font-size:12px; } }
</style>
@endpush
@section('platform-content')
@php
    $metrics = [
        ['Total clients', $total, 'company', ''],
        ['Active subscriptions', $activeSubscriptions, 'jobs', 'is-positive'],
        ['Expired subscriptions', $expired, 'interview-schedule', 'is-warning'],
        ['Active trials', $activeTrials, 'job-onboard', 'is-positive'],
        ['Total client requests', $totalRequests, 'job-applications', ''],
        ['Unread website enquiries', $newEnquiryCount, 'job-alert', ''],
    ];
@endphp
<div class="pd-summary" aria-label="Platform statistics">
    @foreach($metrics as [$label, $value, $icon, $tone])
        <div class="pd-stat {{ $tone }}">
            <span class="pd-icon" aria-hidden="true"><x-ra-sidebar-icon :name="$icon" /></span>
            <div>
                <span class="pd-value">{{ number_format($value) }}</span>
                <span class="pd-label">{{ $label }}</span>
            </div>
        </div>
    @endforeach
</div>

<div class="pd-panels">
    <section class="card pd-panel" aria-labelledby="recent-clients-heading">
        <div class="pd-panel-header">
            <h2 id="recent-clients-heading">Recently created clients</h2>
            <a href="#clients">View client directory &rarr;</a>
        </div>
        <div class="scroll">
            <table>
                <thead><tr><th scope="col">Client</th><th scope="col">Plan</th><th scope="col">Created (UTC)</th></tr></thead>
                <tbody>
                    @forelse($latestClients as $client)
                        <tr>
                            <td>
                                <a href="{{ route('superadmin.tenants.show', $client) }}">{{ $client->name }}</a>
                                <span class="pd-meta">{{ $client->owner_email }}</span>
                            </td>
                            <td>{{ $client->subscription?->plan?->name ?? 'Pending' }}</td>
                            <td>{{ $client->created_at?->format('d M Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No clients yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="card pd-panel" aria-labelledby="recent-activity-heading">
        <div class="pd-panel-header">
            <h2 id="recent-activity-heading">Recent super admin activity</h2>
            <a href="{{ route('superadmin.activity') }}">View activity log &rarr;</a>
        </div>
        <ul class="pd-overview-list">
            @forelse($latestAdminActivity as $log)
                <li>
                    <strong>{{ $log->action_label }}</strong>
                    <span class="pd-meta">
                        {{ $log->admin?->name ?? 'Super admin #'.$log->admin_id }}
                        @if($log->tenant)
                            · <a href="{{ route('superadmin.tenants.show', $log->tenant) }}">{{ $log->tenant->name }}</a>
                        @endif
                        · {{ $log->created_at?->format('d M Y, H:i') }} UTC
                    </span>
                </li>
            @empty
                <li class="muted">No super admin activity yet.</li>
            @endforelse
        </ul>
    </section>
</div>

<section class="card" aria-labelledby="recent-enquiries-heading">
    <div class="pd-panel-header">
        <h2 id="recent-enquiries-heading">Recent website enquiries</h2>
        <a href="{{ route('superadmin.enquiries') }}">Open enquiries inbox &rarr;</a>
    </div>
    @include('saas.enquiry-table', ['enquiries' => $latestEnquiries])
</section>

<div id="clients" class="card pd-clients"><div class="pd-toolbar"><div><h2>Client directory</h2><small>{{ $total }} registered clients</small></div><input class="pd-search" id="client-search" type="search" placeholder="Search this page..." aria-label="Search clients on this page"></div><div class="scroll"><table><thead><tr><th>Client</th><th>Database name</th><th>Owner</th><th>Status</th><th>Plan</th><th>Expiry</th><th>Action</th></tr></thead><tbody>@forelse($tenants as $tenant)<tr data-client-row><td><div class="pd-client"><span class="pd-avatar" aria-hidden="true">{{ mb_substr($tenant->name,0,1) }}</span><div><a href="{{ route('superadmin.tenants.show',$tenant) }}">{{ $tenant->name }}</a> @if($tenant->subscription?->expires_at && !$tenant->subscription->expires_at->isFuture())<span class="pd-badge pd-expired">Expired</span>@endif<br><small>{{ $tenant->slug }}</small><div style="margin-top:12px">@include('saas.client-access-button', ['tenant' => $tenant])</div></div></div></td><td style="overflow-wrap:anywhere">{{ $tenant->database_name ?: 'Not assigned' }}</td><td>{{ $tenant->owner_email }}<br><span class="pd-badge" style="margin-top:6px;background:{{ $tenant->owner_email_verified === true ? '#ecfdf5' : '#fffbeb' }};color:{{ $tenant->owner_email_verified === true ? '#047857' : '#92400e' }}">{{ $tenant->owner_email_verified === null ? 'Verification unavailable' : ($tenant->owner_email_verified ? 'Email verified' : 'Email not verified') }}</span></td><td><span class="pd-badge {{ $tenant->status }}">{{ ucfirst($tenant->status) }}</span></td><td><span class="pd-badge pd-plan">{{ $tenant->subscription?->plan?->name ?? 'Pending' }}</span></td><td>{{ $tenant->subscription?->expires_at?->format('d M Y') ?? 'No expiry' }}</td><td><a class="pd-open" href="{{ route('superadmin.tenants.show',$tenant) }}">Manage &rarr;</a></td></tr>@empty<tr><td colspan="7">No clients yet.</td></tr>@endforelse<tr id="client-no-results" hidden><td colspan="7">No matching clients on this page.</td></tr></tbody></table></div>{{ $tenants->links() }}</div>
<script>document.getElementById('client-search').addEventListener('input',function(){const query=this.value.toLowerCase().trim();let visible=0;document.querySelectorAll('[data-client-row]').forEach(row=>{row.hidden=!row.textContent.toLowerCase().includes(query);if(!row.hidden)visible++});document.getElementById('client-no-results').hidden=!query||visible>0});</script>
@endsection
