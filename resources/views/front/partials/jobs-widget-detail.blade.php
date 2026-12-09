@php
    $panelId = 'widget-application-'.(int) $job['id'];
    $facts = [
        'Job locations' => $job['location'],
        'Salary' => $job['salary'],
        'Job category' => $job['category'],
        'Total positions' => $job['open_positions'],
        'Work experience' => $job['experience'],
        'Employment type' => $job['job_type'],
        'Job reference' => $job['job_code'],
        'Start date' => $job['start_date'],
        'Application deadline' => $job['end_date'],
    ];
@endphp
<header class="job-detail-hero">
    <div class="job-detail-container">
        <nav class="job-detail-breadcrumb" aria-label="Breadcrumb">
            <button type="button" data-back-to-jobs>Job Openings</button>
            <span aria-hidden="true">&rsaquo;</span>
            <span aria-current="page">{{ $job['job_title'] }}</span>
        </nav>
        <div class="job-detail-heading">
            <div>
                @if($job['category'])<span class="job-detail-category">{{ $job['category'] }}</span>@endif
                <h1>{{ $job['job_title'] }}</h1>
                @if($job['location'] || $job['company'])
                    <div class="job-detail-meta">{{ implode(' · ', array_filter([$job['location'], $job['company']])) }}</div>
                @endif
            </div>
            <button type="button" class="apply" data-apply="{{ (int) $job['id'] }}" aria-expanded="false" aria-controls="{{ $panelId }}">Apply for this Job</button>
        </div>
    </div>
</header>
<div class="job-detail-container job-detail-grid">
    <main class="job-detail-card job-detail-content">
        @if($job['description_html'])
            <section><h2>Job description</h2><div>{!! $job['description_html'] !!}</div></section>
        @endif
        @if($job['requirements_html'])
            <section><h2>Requirements</h2><div>{!! $job['requirements_html'] !!}</div></section>
        @endif
        <div id="{{ $panelId }}" class="job-detail-application" hidden>
            <h2>Apply for this Job</h2>
            <p data-load-status role="status"></p>
        </div>
    </main>
    <aside aria-label="Job information">
        <dl class="job-detail-card job-detail-facts">
            @foreach($facts as $label => $value)
                @if(filled($value))
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endif
            @endforeach
        </dl>
        <button type="button" class="apply" data-apply="{{ (int) $job['id'] }}" aria-expanded="false" aria-controls="{{ $panelId }}">Apply for this Job</button>
    </aside>
</div>
