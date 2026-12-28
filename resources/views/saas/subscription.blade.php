@extends('layouts.app')
@section('page-subtitle', 'Manage your plan, review usage and request a renewal.')
@push('head-script')
@include('admin.partials.settings-design-styles')
@include('saas.account-design-styles')
@endpush
@section('content')
<div class="platform-content subscription-page">
@if($subscription?->isExpired() && session()->has('support_access'))
    <form method="post" action="{{ route('superadmin.exit-client') }}" style="text-align:right;margin-bottom:16px">
        @csrf
        <button type="submit" class="secondary">Return to Super Admin</button>
    </form>
@endif
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@include('saas.subscription-content')
</div>
@endsection
