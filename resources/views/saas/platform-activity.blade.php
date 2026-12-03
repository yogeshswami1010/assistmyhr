@extends('saas.platform-layout')
@section('platform-content')
<div class="card">
    <h2>Platform activity</h2>
    <form method="get" action="{{ route('superadmin.activity') }}">
        <label for="activity-admin">Performed by</label>
        <select id="activity-admin" name="admin_id">
            <option value="">All activity</option>
            @foreach($admins as $admin)
                <option value="{{ $admin->id }}" @selected((string) $admin->id === (string) $adminId)>{{ $admin->name }} ({{ $admin->email }})</option>
            @endforeach
        </select>
        <button type="submit">Filter</button>
    </form>
    @include('saas.audit', ['logs' => $logs])
    {{ $logs->links() }}
</div>
@endsection
