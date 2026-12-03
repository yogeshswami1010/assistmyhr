@extends('saas.platform-layout')
@section('hide-ra-page-header', 'true')
@push('head-script')
@include('saas.platform-directory-styles')
@endpush
@section('platform-content')
<section class="card platform-directory" aria-labelledby="platform-activity-title">
    <div class="platform-directory-header">
        <div class="directory-title">
            <span class="directory-icon" aria-hidden="true"><x-ra-sidebar-icon name="report" /></span>
            <h2 id="platform-activity-title">Activity log</h2>
        </div>
        <span class="platform-directory-count">{{ number_format($logs->total()) }} {{ $logs->total() === 1 ? 'event' : 'events' }}</span>
    </div>
    <form class="platform-filter-bar platform-directory-filters" method="get" action="{{ route('superadmin.activity') }}">
        <label>
            <span>Performed by</span>
            <select name="admin_id">
                <option value="">All activity</option>
                @foreach($admins as $admin)
                    <option value="{{ $admin->id }}" @selected((string) $admin->id === (string) $adminId)>{{ $admin->name }} ({{ $admin->email }})</option>
                @endforeach
            </select>
        </label>
        <div class="platform-filter-actions">
            <button type="submit">Apply filter</button>
            @if($adminId)<a href="{{ route('superadmin.activity') }}">Clear filter</a>@endif
        </div>
    </form>
    @include('saas.audit', ['logs' => $logs, 'collapseChanges' => true])
    @if($logs->hasPages())<footer class="platform-directory-footer">{{ $logs->links() }}</footer>@endif
</section>
@endsection
