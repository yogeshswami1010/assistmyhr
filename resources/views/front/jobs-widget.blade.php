<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ isset($job) ? $job['job_title'] : 'Current job openings' }}</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:24px;background:#f8fafc;color:#17233b;font:15px/1.6 system-ui,sans-serif}h1{font-size:26px;margin:0}header p{color:#64748b;margin:6px 0 24px}.jobs{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:18px}article{background:white;border:1px solid #e2e8f0;border-radius:16px;padding:24px}h2{font-size:19px;margin:0 0 8px}.meta{color:#64748b;font-size:13px}a{color:#2563eb}.apply{display:inline-block;border:0;cursor:pointer;padding:10px 18px;border-radius:10px;background:#2563eb;color:white;text-decoration:none;font-weight:600;margin-top:12px}.widget-details{white-space:pre-wrap}.widget-form{display:grid;gap:12px;margin-top:16px}.widget-form label{display:block;font-weight:600}.widget-form input:not([type=checkbox]),.widget-form select,.widget-form textarea{display:block;width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:6px;background:white;color:inherit;font:inherit}.widget-form button{justify-self:start}.widget-error{color:#991b1b}.pagination{display:flex;gap:20px;align-items:center;margin:24px 0}
 .job-detail{max-width:900px;margin:16px auto 0}.job-detail h1{font-size:clamp(24px,5vw,36px);line-height:1.2;overflow-wrap:anywhere}.job-facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,155px),1fr));gap:12px;margin:20px 0}.job-facts div{padding:10px 14px;background:#f1f5f9;border-radius:8px}.job-facts dt{color:#475569;font-size:13px}.job-facts dd{margin:0;font-weight:600;overflow-wrap:anywhere}.job-nav{margin-top:12px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:8px;background:white;color:#1e40af;cursor:pointer;font-weight:600}.job-detail section{margin-top:22px}
</style></head><body>
@if(isset($job))
    @include('front.partials.jobs-widget-detail', ['job' => $job])
@else
<header><h1>Current job openings</h1><p>{{ $feed['total_jobs'] }} active positions</p></header>
<div class="jobs">
@forelse($feed['jobs'] as $job)
    <article>
        <h2>{{ $job['job_title'] }}</h2>
        <p class="meta">{{ implode(' · ', array_filter([$job['company'], $job['location'], $job['job_type']])) }}</p>
        @if($job['salary'])<p>{{ $job['salary'] }}</p>@endif
        <button type="button" class="job-nav" data-view-job="{{ (int) $job['id'] }}">View job details</button>
        <button type="button" class="apply" data-apply="{{ (int) $job['id'] }}" aria-expanded="false" aria-controls="widget-application-{{ (int) $job['id'] }}">Apply now</button>
        <div id="widget-application-{{ (int) $job['id'] }}" hidden><p data-load-status role="status"></p></div>
    </article>
@empty
    <p>No open positions right now. Please check back soon.</p>
@endforelse
</div>
@if($feed['pagination']['last_page']>1)<nav class="pagination" aria-label="Jobs pages">@if($feed['pagination']['current_page']>1)<a href="{{ $request->fullUrlWithQuery(['page'=>$feed['pagination']['current_page']-1]) }}">Previous</a>@endif<span>Page {{ $feed['pagination']['current_page'] }} of {{ $feed['pagination']['last_page'] }}</span>@if($feed['pagination']['has_more'])<a href="{{ $request->fullUrlWithQuery(['page'=>$feed['pagination']['current_page']+1]) }}">Next</a>@endif</nav>@endif
@endif
<script src="{{ asset('js/jobs-widget.js') }}?v={{ filemtime(public_path('js/jobs-widget.js')) }}" defer></script>
</body></html>
