@extends($subscription?->isExpired() ? 'saas.renewal-layout' : 'layouts.app')
@section('page-subtitle', 'Manage your plan, review usage and request a renewal.')
@push('head-script')
@unless($subscription?->isExpired())
    @include('admin.partials.settings-design-styles')
@endunless
@include('saas.account-design-styles')
@endpush
@section('content')
<div class="platform-content subscription-page">
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@include('saas.subscription-content')
</div>
@endsection
