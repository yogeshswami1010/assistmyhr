<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ isset($job) ? $job['job_title'] : 'Current job openings' }}</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:24px;background:#f8fafc;color:#17233b;font:15px/1.6 system-ui,sans-serif}h1{font-size:26px;margin:0}header p{color:#64748b;margin:6px 0 24px}article{background:white;border:1px solid #e2e8f0;border-radius:16px;padding:24px}h2{font-size:19px;margin:0 0 8px}.meta{color:#64748b;font-size:13px}a{color:#2563eb}.apply{display:inline-block;border:0;cursor:pointer;padding:10px 18px;border-radius:10px;background:#2563eb;color:white;text-decoration:none;font-weight:600;margin-top:12px}.widget-details{white-space:pre-wrap}.widget-form{display:grid;gap:12px;margin-top:16px}.widget-form label{display:block;font-weight:600}.widget-form input:not([type=checkbox]),.widget-form select,.widget-form textarea{display:block;width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:6px;background:white;color:inherit;font:inherit}.widget-form button{justify-self:start}.widget-error{color:#991b1b}.widget-confirmation{margin:48px auto;padding:24px;max-width:620px;text-align:center;font-size:20px;font-weight:700;color:#172b50}.pagination{display:flex;gap:20px;align-items:center;margin:24px 0}
</style>
@if(isset($job))
    <link rel="stylesheet" href="{{ asset('css/jobs-widget-detail.css') }}?v={{ filemtime(public_path('css/jobs-widget-detail.css')) }}">
@else
    <link rel="stylesheet" href="{{ asset('css/jobs-widget-list.css') }}?v={{ filemtime(public_path('css/jobs-widget-list.css')) }}">
@endif
</head><body @class(['widget-detail-page' => isset($job), 'widget-list-page' => !isset($job)])>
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
<script src="{{ asset('js/jobs-widget.js') }}?v={{ filemtime(public_path('js/jobs-widget.js')) }}" defer></script>
</body></html>
