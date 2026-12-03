@extends('saas.platform-layout')
@section('page-subtitle', 'Review demo requests and contact messages from the website.')
@push('head-script')
@include('saas.enquiry-styles')
@endpush
@section('platform-content')
@php
    $unreadOnly = ($filters['unread'] ?? '') === '1';
    $searchFilters = array_filter(array_intersect_key($filters, ['q' => true, 'kind' => true]), fn ($value) => $value !== null && $value !== '');
    $resetUrl = route('superadmin.enquiries', $unreadOnly ? ['unread' => 1] : []);
@endphp
<section class="card enquiry-inbox" aria-label="Enquiry inbox">
    <nav class="enquiry-views" aria-label="Inbox views">
        <a href="{{ route('superadmin.enquiries', $searchFilters) }}" @if(!$unreadOnly) aria-current="page" @endif>All enquiries</a>
        <a href="{{ route('superadmin.enquiries', $searchFilters + ['unread' => 1]) }}" @if($unreadOnly) aria-current="page" @endif>
            Unread <span class="enquiry-view-count">{{ number_format($newEnquiryCount) }}</span>
        </a>
    </nav>
    <form method="get" action="{{ route('superadmin.enquiries') }}" class="enquiry-filterbar">
        @if($unreadOnly)<input type="hidden" name="unread" value="1">@endif
        <label class="enquiry-search">
            <span>Search enquiries</span>
            <span class="enquiry-search-field">
                <x-ra-sidebar-icon name="zoom" />
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, email, company or topic" maxlength="254">
            </span>
        </label>
        <label>
            <span>Request type</span>
            <select name="kind">
                <option value="">All request types</option>
                <option value="demo" @selected(($filters['kind'] ?? '') === 'demo')>Demo requests</option>
                <option value="contact" @selected(($filters['kind'] ?? '') === 'contact')>Contact enquiries</option>
            </select>
        </label>
        <div class="enquiry-filter-actions">
            <button type="submit">Apply filters</button>
            @if($searchFilters)<a href="{{ $resetUrl }}">Clear filters</a>@endif
        </div>
    </form>
    @include('saas.enquiry-table', ['enquiryEmptyMessage' => $searchFilters ? 'No enquiries match these filters.' : ($unreadOnly ? 'No unread enquiries.' : 'No website enquiries yet.')])
    @if($enquiries->total())
        <footer class="enquiry-inbox-footer">
            <span>Showing {{ $enquiries->firstItem() ?? 0 }}–{{ $enquiries->lastItem() ?? 0 }} of {{ number_format($enquiries->total()) }} enquiries</span>
            @if($enquiries->hasPages()){{ $enquiries->links() }}@endif
        </footer>
    @endif
</section>
@endsection
