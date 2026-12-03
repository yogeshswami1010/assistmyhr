@extends('saas.platform-layout')
@section('hide-ra-page-header', 'true')
@push('head-script')
<style>
.pd-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; margin-bottom:22px; }
.pd-stat { display:flex; align-items:center; gap:14px; min-width:0; padding:20px; background:#fff; border:1px solid #e2e8f0; border-radius:16px; }
.platform-content a.pd-stat { text-decoration:none; }
.pd-stat:focus-visible { outline:2px solid #2563eb; outline-offset:3px; }
.pd-stat:first-child { background:#112240; border-color:#112240; }
.pd-stat:hover { border-color:#2563eb; box-shadow:0 3px 12px rgb(37 99 235 / 14%); }
.pd-stat:first-child .pd-value { color:#fff; }
.pd-stat:first-child .pd-label { color:#d4e0f4; }
.pd-icon { display:grid; place-items:center; width:42px; height:42px; border-radius:12px; flex:none; color:#1d4ed8; background:#eff6ff; }
.pd-icon svg { width:21px; height:21px; stroke:currentColor; stroke-width:1.75; stroke-linecap:round; stroke-linejoin:round; }
.pd-stat:first-child .pd-icon { background:#263c60; color:#fff; }
.pd-stat.is-positive .pd-icon { color:#047857; background:#ecfdf5; }
.pd-stat.is-warning .pd-icon { color:#be123c; background:#fff1f2; }
.pd-value { display:block; color:#17233b; font-size:28px; line-height:1.15; font-weight:750; font-variant-numeric:tabular-nums; }
.pd-label { display:block; margin-top:4px; color:#475569; font-size:13px; font-weight:600; }
.pd-stat-arrow { margin-left:auto; color:#475569; }
.pd-stat:first-child .pd-stat-arrow { color:#d4e0f4; }
.pd-panels { display:grid; grid-template-columns:minmax(0,1.2fr) minmax(0,1fr); gap:18px; align-items:start; }
.pd-panel { min-width:0; }
.pd-panel-header { display:flex; justify-content:space-between; align-items:baseline; flex-wrap:wrap; gap:8px 16px; margin-bottom:16px; }
.pd-panel-header h2 { margin:0; }
.pd-panel-header a { font-weight:600; }
.pd-panel .pd-meta { display:block; margin-top:4px; color:#64748b; font-size:12px; overflow-wrap:anywhere; }
.pd-overview-list { list-style:none; padding:0; margin:0; }
.pd-overview-list li { padding:12px 0; border-top:1px solid #e2e8f0; }
@media(max-width:1050px) { .pd-summary { grid-template-columns:repeat(2,minmax(0,1fr)); } .pd-panels { grid-template-columns:minmax(0,1fr); } }
@media(max-width:460px) { .pd-summary { gap:8px; } .pd-stat { padding:12px 10px; gap:8px; } .pd-icon { width:28px; height:28px; } .pd-icon svg { width:16px; height:16px; } .pd-value { font-size:22px; } .pd-label { font-size:12px; } }
</style>
@endpush
@section('platform-content')
@php
    $metrics = [
        ['Total clients', $total, 'company', '', route('superadmin.clients')],
        ['Active subscriptions', $activeSubscriptions, 'jobs', 'is-positive', route('superadmin.clients', ['subscription' => 'active'])],
        ['Expired subscriptions', $expired, 'interview-schedule', 'is-warning', route('superadmin.clients', ['subscription' => 'expired'])],
        ['Active trials', $activeTrials, 'job-onboard', 'is-positive', route('superadmin.clients', ['subscription' => 'trialing'])],
        ['Total client requests', $totalRequests, 'job-applications', '', route('superadmin.requests')],
        ['Unread website enquiries', $newEnquiryCount, 'job-alert', '', route('superadmin.enquiries', ['unread' => 1])],
    ];
@endphp
<div class="pd-summary" aria-label="Platform statistics">
    @foreach($metrics as [$label, $value, $icon, $tone, $url])
        <a class="pd-stat {{ $tone }}" href="{{ $url }}">
            <span class="pd-icon" aria-hidden="true"><x-ra-sidebar-icon :name="$icon" /></span>
            <div>
                <span class="pd-value">{{ number_format($value) }}</span>
                <span class="pd-label">{{ $label }}</span>
            </div>
            <span class="pd-stat-arrow" aria-hidden="true">&rarr;</span>
        </a>
    @endforeach
</div>

<div class="pd-panels">
    <section class="card pd-panel" aria-labelledby="recent-clients-heading">
        <div class="pd-panel-header">
            <h2 id="recent-clients-heading">Recently created clients</h2>
            <a href="{{ route('superadmin.clients') }}">View client directory &rarr;</a>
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

@endsection
