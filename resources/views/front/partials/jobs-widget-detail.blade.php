<button type="button" class="job-nav" data-back-to-jobs>Back to job openings</button>
<article class="job-detail">
    <header>
        <h1>{{ $job['job_title'] }}</h1>
        @if($job['company'])<p>{{ $job['company'] }}</p>@endif
    </header>
    <dl class="job-facts">
        @foreach([
            'Location' => $job['location'],
            'Employment type' => $job['job_type'],
            'Salary' => $job['salary'],
            'Work experience' => $job['experience'],
            'Open positions' => $job['open_positions'],
            'Category' => $job['category'],
            'Job reference' => $job['job_code'],
            'Start date' => $job['start_date'],
            'Application deadline' => $job['end_date'],
        ] as $label => $value)
            @if(filled($value))
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endif
        @endforeach
    </dl>
    @if($job['description'])
        <section><h2>Job description</h2><div class="widget-details">{{ $job['description'] }}</div></section>
    @endif
    @if($job['requirements'])
        <section><h2>Requirements</h2><div class="widget-details">{{ $job['requirements'] }}</div></section>
    @endif
    <button type="button" class="apply" data-apply="{{ (int) $job['id'] }}" aria-expanded="false" aria-controls="widget-application-{{ (int) $job['id'] }}">Apply now</button>
    <div id="widget-application-{{ (int) $job['id'] }}" hidden><p data-load-status role="status"></p></div>
</article>
