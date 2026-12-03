@extends('saas.platform-layout')
@section('page-subtitle', 'Review demo requests and contact messages from the website.')
@push('head-script')
@include('saas.enquiry-styles')
@include('saas.platform-directory-styles')
@endpush
@section('platform-content')
<section class="card platform-directory" aria-labelledby="website-inbox-title">
    <div class="platform-directory-header">
        <div>
            <h2 id="website-inbox-title">Enquiry inbox</h2>
            <p>{{ number_format($enquiries->total()) }} {{ \Illuminate\Support\Str::plural('result', $enquiries->total()) }}</p>
        </div>
        <a class="platform-directory-badge is-positive" href="{{ route('superadmin.enquiries', ['unread' => 1]) }}">{{ number_format($newEnquiryCount) }} unread</a>
    </div>
    <form method="get" action="{{ route('superadmin.enquiries') }}" class="platform-directory-filters">
        <label class="platform-directory-search"><span>Search enquiries</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, email, company or topic" maxlength="254"></label>
        <label><span>Request type</span><select name="kind"><option value="">All requests</option><option value="demo" @selected(($filters['kind'] ?? '') === 'demo')>Demo requests</option><option value="contact" @selected(($filters['kind'] ?? '') === 'contact')>Contact enquiries</option></select></label>
        <label><span>Read status</span><select name="unread"><option value="">All messages</option><option value="1" @selected(($filters['unread'] ?? '') === '1')>Unread only</option></select></label>
        <div class="platform-directory-actions"><button type="submit">Apply filters</button><a href="{{ route('superadmin.enquiries') }}">Reset</a></div>
    </form>
    @include('saas.enquiry-table', ['enquiryEmptyMessage' => array_filter($filters) ? 'No enquiries match these filters.' : 'No website enquiries yet.'])
    @if($enquiries->hasPages())<div class="platform-directory-footer">{{ $enquiries->links() }}</div>@endif
</section>
@endsection
