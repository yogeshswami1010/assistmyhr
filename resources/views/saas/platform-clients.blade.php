@extends('saas.platform-layout')
@section('page-subtitle', 'Manage client workspaces, subscriptions and account access.')
@push('head-script')
@include('saas.platform-directory-styles')
@endpush
@section('platform-content')
@php($hasFilters = (bool) array_filter($filters, fn ($value) => $value !== null && $value !== ''))
<section class="card platform-directory" aria-labelledby="client-directory-title">
    <div class="platform-directory-header">
        <div class="directory-title">
            <span class="directory-icon" aria-hidden="true"><x-ra-sidebar-icon name="company" /></span>
            <h2 id="client-directory-title">Client directory</h2>
        </div>
        <span class="platform-directory-count">{{ number_format($clients->total()) }} {{ \Illuminate\Support\Str::plural('client', $clients->total()) }}</span>
    </div>
    <form method="get" action="{{ route('superadmin.clients') }}" class="platform-directory-filters">
        <label class="platform-directory-search">
            <span>Search clients</span>
            <span class="directory-search-field"><x-ra-sidebar-icon name="zoom" /><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Client name, workspace or owner email" maxlength="254"></span>
        </label>
        <label><span>Workspace status</span>
            <select name="status">
                <option value="">All statuses</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label><span>Subscription status</span>
            <select name="subscription">
                <option value="">All subscriptions</option>
                @foreach($subscriptionStatuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['subscription'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <div class="platform-directory-actions">
            <button type="submit">Apply filters</button>
            @if($hasFilters)<a href="{{ route('superadmin.clients') }}">Clear filters</a>@endif
        </div>
    </form>
    <div class="scroll">
        <table class="platform-directory-table">
            <thead><tr><th scope="col">Client</th><th scope="col">Owner</th><th scope="col">Workspace status</th><th scope="col">Subscription</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse($clients as $tenant)
                    <tr>
                        <td>
                            <div class="platform-directory-client">
                                <span class="platform-directory-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($tenant->name, 0, 1)) }}</span>
                                <div>
                                    <a href="{{ route('superadmin.tenants.show', $tenant) }}">{{ $tenant->name }}</a>
                                    <small>{{ $tenant->slug }}</small>
                                    @if($tenant->database_name)<small>Database {{ $tenant->database_name }}</small>@endif
                                </div>
                            </div>
                        </td>
                        <td>
                            {{ $tenant->owner_email }}
                            <small>{{ $tenant->owner_email_verified === null ? 'Verification unavailable' : ($tenant->owner_email_verified ? 'Email verified' : 'Email unverified') }}</small>
                        </td>
                        <td>
                            <span @class(['platform-directory-badge', 'is-positive' => $tenant->status === 'active', 'is-warning' => in_array($tenant->status, ['suspended', 'failed'], true), 'is-pending' => $tenant->status === 'provisioning'])>
                                {{ $statuses[$tenant->status] ?? ucfirst($tenant->status) }}
                            </span>
                        </td>
                        <td>
                            <strong>{{ $tenant->subscription?->plan?->name ?? 'Pending' }}</strong>
                            @if($tenant->subscription?->isExpired())
                                <span class="platform-directory-badge is-warning">Expired</span>
                            @endif
                            @if($tenant->subscription?->expires_at)
                                <small>Expiry {{ $tenant->subscription->expires_at->format('d M Y') }}</small>
                            @elseif($tenant->subscription)
                                <small>No expiry</small>
                            @endif
                        </td>
                        <td><div class="platform-directory-client-actions">
                            <a class="platform-directory-manage" href="{{ route('superadmin.tenants.show', $tenant) }}">Manage <span aria-hidden="true">&rarr;</span></a>
                            @include('saas.client-access-button', ['tenant' => $tenant])
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="platform-directory-empty">{{ $hasFilters ? 'No clients match these filters.' : 'No clients yet.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($clients->hasPages())<div class="platform-directory-footer">{{ $clients->links() }}</div>@endif
</section>
@endsection
