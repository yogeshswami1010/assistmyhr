@extends('saas.platform-layout')
@section('page-subtitle', 'Review client requests for plan changes and subscription renewals.')
@push('head-script')
@include('saas.platform-directory-styles')
@endpush
@section('platform-content')
<section class="card platform-directory" aria-labelledby="client-requests-title">
    <div class="platform-directory-header">
        <div class="directory-title">
            <span class="directory-icon" aria-hidden="true"><x-ra-sidebar-icon name="job-applications" /></span>
            <div>
                <h2 id="client-requests-title">Plan and renewal requests</h2>
                <p>Open the client’s workspace to apply a plan change or extend a subscription.</p>
            </div>
        </div>
        <span class="platform-directory-count">{{ number_format($requests->total()) }} {{ $requests->total() === 1 ? 'request' : 'requests' }}</span>
    </div>
    <div class="scroll">
        <table class="platform-directory-table">
            <thead><tr><th scope="col">Client</th><th scope="col">Requested plan</th><th scope="col">Seats and total</th><th scope="col">Message</th><th scope="col">Received (UTC)</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse($requests as $item)
                    @php($requestDetails = $item->after ?? [])
                    <tr>
                        <td><strong>{{ $item->tenant?->name ?? 'Deleted client' }}</strong></td>
                        <td>
                            <strong>{{ $plans->get($requestDetails['plan_id'] ?? null)?->name ?? 'Unavailable plan' }}</strong>
                            @isset($requestDetails['duration_days'])<small>{{ $requestDetails['duration_days'] }} days requested</small>@endisset
                        </td>
                        <td>
                            @isset($requestDetails['seat_count'])
                                {{ $requestDetails['seat_count'] }} users
                                @isset($requestDetails['total_price'])<small>{{ $requestDetails['currency'] ?? '' }} {{ $requestDetails['total_price'] }} total</small>@endisset
                            @else
                                —
                            @endisset
                        </td>
                        <td class="directory-message">{{ $item->reason }}</td>
                        <td>
                            <time datetime="{{ $item->created_at?->toIso8601String() }}">{{ $item->created_at?->utc()->format('d M Y') }}</time>
                            <small>{{ $item->created_at?->utc()->format('H:i') }}</small>
                        </td>
                        <td>
                            @if($item->tenant)<a class="platform-directory-manage" href="{{ route('superadmin.tenants.show', $item->tenant) }}">Manage client &rarr;</a>@else — @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="platform-directory-empty">No client requests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($requests->hasPages())<footer class="platform-directory-footer">{{ $requests->links() }}</footer>@endif
</section>
@endsection
