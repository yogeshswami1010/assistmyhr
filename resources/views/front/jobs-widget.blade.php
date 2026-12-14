<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ isset($job) ? $job['job_title'] : 'Current job openings' }}</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:24px;background:#fff;color:#222;font:15px/1.6 system-ui,sans-serif}h1{font-size:26px;margin:0}header p{color:#595959;margin:6px 0 24px}article{background:white;border:1px solid #ddd;border-radius:16px;padding:24px}h2{font-size:19px;margin:0 0 8px}.meta{color:#595959;font-size:13px}a{color:#333;text-underline-offset:3px}input,select,textarea{accent-color:#333}.apply:hover{background:#111}.apply{display:inline-block;border:0;cursor:pointer;padding:10px 18px;border-radius:10px;background:#333;color:white;text-decoration:none;font-weight:600;margin-top:12px}.widget-details{white-space:pre-wrap}.widget-form{display:grid;gap:12px;margin-top:16px}.widget-form label{display:block;font-weight:600}.widget-form input:not([type=checkbox]),.widget-form select,.widget-form textarea{display:block;width:100%;padding:8px;border:1px solid #bdbdbd;border-radius:6px;background:white;color:inherit;font:inherit}.widget-form button{justify-self:start}.widget-error{color:#991b1b}.pagination{display:flex;gap:20px;align-items:center;margin:24px 0}

body.widget-confirmed {
    display: grid;
    min-height: 100vh;
    min-height: 100svh;
    place-items: center;
    padding: 24px;
    background: #f7f7f7;
}
.widget-confirmation {
    width: min(100%, 490px);
    padding: clamp(30px, 7vw, 56px) 24px;
    border: 1px solid #ddd;
    border-radius: 22px;
    background: #fff;
    box-shadow: 0 18px 54px #0000000b;
    text-align: center;
}
.widget-confirmation-icon {
    display: grid;
    place-items: center;
    width: 64px;
    height: 64px;
    margin: 0 auto 22px;
    border: 1px solid #e5e5e5;
    border-radius: 50%;
    background: #f5f5f5;
    color: #333;
}
.widget-confirmation h1 {
    color: #222;
    font-size: clamp(23px, 5vw, 32px);
    line-height: 1.2;
    letter-spacing: -.025em;
}
.widget-confirmation h1:focus-visible { outline: 2px solid #333; outline-offset: 6px; border-radius: 4px; }
.widget-confirmation p { margin: 10px 0 0; color: #555; }
</style>
@if(isset($job))
    <link rel="stylesheet" href="{{ asset('css/jobs-widget-detail.css') }}?v={{ filemtime(public_path('css/jobs-widget-detail.css')) }}">
@else
    <link rel="stylesheet" href="{{ asset('css/jobs-widget-list.css') }}?v={{ filemtime(public_path('css/jobs-widget-list.css')) }}">
@endif
@if($request->query('theme') === 'dark')
<style>
    body.widget-dark, body.widget-dark.widget-confirmed {
        color-scheme: dark;
        background: #000;
        color: #fff;
    }
    .widget-dark .jobs, .widget-dark .job-row, .widget-dark .job-detail-card,
    .widget-dark .widget-confirmation, .widget-dark .job-detail-hero {
        background: #111;
        border-color: #454545;
    }
    .widget-dark .job-row:hover, .widget-dark .job-row:focus-within,
    .widget-dark .job-row-logo, .widget-dark .job-detail-category,
    .widget-dark .widget-confirmation-icon { background: #262626; color: #fff; border-color: #505050; }
    .widget-dark .job-row + .job-row, .widget-dark .job-detail-content section > h2,
    .widget-dark .job-detail-facts > div + div { border-color: #454545; }
    .widget-dark .job-list-heading p, .widget-dark .job-row-location,
    .widget-dark .job-row-reference, .widget-dark .job-row-facts dt,
    .widget-dark .job-detail-meta, .widget-dark .job-detail-content h2,
    .widget-dark .job-detail-facts dt, .widget-dark .job-list-empty,
    .widget-dark .widget-confirmation p { color: #ddd; }
    .widget-dark .job-list-heading h1,
    .widget-dark .job-row-title h2,
    .widget-dark .job-detail-heading h1,
    .widget-dark .job-detail-content h2,
    .widget-dark .widget-confirmation h1 { color: #fff !important; }
    .widget-dark a { color: #fff; }
    .widget-dark .job-row-action, .widget-dark .job-detail-back, .widget-dark .apply {
        background: #f5f5f5;
        border-color: #aaa;
        color: #171717;
    }
    .widget-dark .job-row-action:hover, .widget-dark .job-detail-back:hover, .widget-dark .apply:hover { background: #ddd; }
    .widget-dark :is(button, a, input, select, textarea, h1):focus-visible { outline: 2px solid #fff; outline-offset: 3px; }
    .widget-dark .widget-form :is(input:not([type=checkbox]), select, textarea) {
        background: #191919;
        color: #fff;
        border-color: #626262;
    }
    .widget-dark .job-detail-content section > div [style] { color: inherit !important; background-color: transparent !important; }
    .widget-dark .widget-error { color: #ffb4b4; }
</style>
@endif
</head><body @class(['widget-detail-page' => isset($job), 'widget-list-page' => !isset($job), 'widget-dark' => $request->query('theme') === 'dark'])>
@if(isset($job))
    @include('front.partials.jobs-widget-detail', ['job' => $job])
@else
<header class="job-list-heading">
    <h1>Current job openings</h1>
    <p>{{ $feed['total_jobs'] }} {{ \Illuminate\Support\Str::plural('active job', $feed['total_jobs']) }}</p>
</header>
<main class="jobs" aria-label="Open jobs">
@forelse($feed['jobs'] as $job)
    <article class="job-row">
        <div class="job-row-identity">
            <div class="job-row-logo" aria-hidden="true">
                @if($job['company_logo_url'])
                    <img src="{{ $job['company_logo_url'] }}" alt="" loading="lazy">
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="7" width="18" height="13" rx="2.5"/>
                        <path d="M8 7V5.5A1.5 1.5 0 0 1 9.5 4h5A1.5 1.5 0 0 1 16 5.5V7M3 12h18M10 12v2h4v-2"/>
                    </svg>
                @endif
            </div>
            <div class="job-row-title">
                <h2>{{ $job['job_title'] }}</h2>
                @if($job['location'] || $job['job_type'])
                    <p class="job-row-location">{{ implode(' · ', array_filter([$job['location'], $job['job_type']])) }}</p>
                @endif
                @if($job['job_code'])<p class="job-row-reference">Job code {{ $job['job_code'] }}</p>@endif
            </div>
        </div>
        <dl class="job-row-facts" aria-label="Job facts">
            <div><dt>Salary</dt><dd>{{ $job['salary'] ?: 'Not listed' }}</dd></div>
            <div><dt>Experience</dt><dd>{{ $job['experience'] ?: 'Not listed' }}</dd></div>
        </dl>
        <button type="button" class="job-row-action" data-view-job="{{ (int) $job['id'] }}" aria-label="View details for {{ $job['job_title'] }}">View Details <span aria-hidden="true">&rarr;</span></button>
    </article>
@empty
    <p class="job-list-empty">No open positions right now. Please check back soon.</p>
@endforelse
</main>
@if($feed['pagination']['last_page']>1)<nav class="pagination" aria-label="Jobs pages">@if($feed['pagination']['current_page']>1)<a href="{{ $request->fullUrlWithQuery(['page'=>$feed['pagination']['current_page']-1]) }}">Previous</a>@endif<span>Page {{ $feed['pagination']['current_page'] }} of {{ $feed['pagination']['last_page'] }}</span>@if($feed['pagination']['has_more'])<a href="{{ $request->fullUrlWithQuery(['page'=>$feed['pagination']['current_page']+1]) }}">Next</a>@endif</nav>@endif
@endif
<template id="widget-confirmation-template">
    <main class="widget-confirmation" aria-labelledby="widget-confirmation-title">
        <div class="widget-confirmation-icon" aria-hidden="true">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m5 12 4 4L19 6"/>
            </svg>
        </div>
        <h1 id="widget-confirmation-title" tabindex="-1">Application submitted</h1>
        <p>Thank you for applying.</p>
        <button type="button" class="apply" data-back-to-jobs>Job openings</button>
    </main>
</template>
<script src="{{ asset('js/jobs-widget.js') }}?v={{ filemtime(public_path('js/jobs-widget.js')) }}" defer></script>
</body></html>
