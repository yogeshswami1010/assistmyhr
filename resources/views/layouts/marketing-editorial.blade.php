@extends('layouts.marketing-page')

@push('styles')
<link rel="canonical" href="https://assistmyhr.com@yield('canonical-path')">
<link rel="stylesheet" href="{{ asset('marketing/editorial.css') }}">
@endpush

@section('content')
<article class="editorial-page">
    <header class="editorial-hero">
        <div class="editorial-inner">
            <h1>@yield('heading')</h1>
            <p>@yield('intro')</p>
            @yield('hero-action')
        </div>
    </header>
    <div class="editorial-inner editorial-body">
        @yield('article')
    </div>
</article>
@endsection
