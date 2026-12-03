@extends('layouts.marketing-page')

@section('title', 'AI Candidate Search Software | AssistMyHR')
@section('description', 'See how AssistMyHR uses natural-language searches to help HR teams find and review relevant candidates in their indexed workspace records.')
@section('body-class', 'marketing-ai-search')

@push('styles')
<link rel="canonical" href="https://assistmyhr.com/features/ai-candidate-search/">
<link rel="stylesheet" href="{{ asset('marketing/ai-candidate-search.css') }}">
@endpush

@section('content')
<article class="ai-search-page">
    <header class="ai-search-hero">
        <div class="ai-search-container">
            <nav class="ai-search-breadcrumb" aria-label="Breadcrumb">
                <a href="/">Home</a><span aria-hidden="true">/</span><span aria-current="page">AI Candidate Search</span>
            </nav>
            <div class="ai-search-hero-grid">
                <div>
                    <h1>AI Candidate <span>Search</span></h1>
                    <p class="ai-search-lead">Describe the role in plain language. Find relevant candidates from the CVs your team has indexed in AssistMyHR.</p>
                    <div class="ai-search-actions">
                        <a class="ai-search-button" href="/request-demo">Request a demo <span aria-hidden="true">→</span></a>
                        <a class="ai-search-jump" href="#search-workflow">See how it works <span aria-hidden="true">↓</span></a>
                    </div>
                </div>
                <figure class="ai-search-screen">
                    <a href="/marketing/assets/ai-candidate-search-screenshot.png">
                        <img src="/marketing/assets/ai-candidate-search-screenshot.png" width="1921" height="869" fetchpriority="high"
                            alt="AssistMyHR search workspace showing a natural-language query field, example queries, and CV indexing controls.">
                    </a>
                    <figcaption><span>Candidate search workspace</span><a href="/marketing/assets/ai-candidate-search-screenshot.png">View full size <span aria-hidden="true">↗</span></a></figcaption>
                </figure>
            </div>
        </div>
    </header>

    <section class="ai-search-container ai-search-section" id="search-workflow" aria-labelledby="search-workflow-title">
        <div class="ai-search-section-heading">
            <h2 id="search-workflow-title">From search to shortlist</h2>
        </div>
        <ol class="ai-search-steps">
            <li>
                <span class="ai-search-step-number" aria-hidden="true">01</span>
                <h3>Index your CVs</h3>
                <p>Index the resumes in your talent pool that you want the search to cover.</p>
            </li>
            <li>
                <span class="ai-search-step-number" aria-hidden="true">02</span>
                <h3>Describe the role</h3>
                <p>Include the skills, experience, and location that matter for the opening.</p>
            </li>
            <li>
                <span class="ai-search-step-number" aria-hidden="true">03</span>
                <h3>Review the results</h3>
                <p>Open candidate records to check the original application. Save searches you want to run again.</p>
            </li>
        </ol>
    </section>

    <section class="ai-search-results" aria-labelledby="search-results-title">
        <div class="ai-search-container ai-search-results-grid">
            <div class="ai-search-results-copy">
                <h2 id="search-results-title">See why a candidate appeared</h2>
                <p>Results surface skills and match scores so you can decide which candidate records to open first.</p>
                <blockquote class="ai-search-example">
                    <p>Web developer in Toronto with Laravel and Vue experience</p>
                    <footer>Example search</footer>
                </blockquote>
                <div class="ai-search-limits">
                    <h3>What to check before shortlisting</h3>
                    <p>Results depend on which CVs are indexed and how complete those records are. Use scores as a starting point and verify relevant experience in the original application.</p>
                </div>
            </div>
            <figure class="ai-search-screen ai-search-results-screen">
                <img src="/marketing/assets/ai-candidate-results-screenshot.png" width="581" height="671" loading="lazy"
                    alt="Example Web Developer search results showing candidate skills and match scores.">
                <figcaption><span>Example search results</span><a href="/marketing/assets/ai-candidate-results-screenshot.png">View full size <span aria-hidden="true">↗</span></a></figcaption>
            </figure>
        </div>
    </section>

    <section class="ai-search-container ai-search-section">
        <div class="ai-search-footer-cta">
            <div>
                <h2>See how search fits your hiring workflow</h2>
                <p>Explore <a href="/solutions/employers/">applicant tracking for employer HR teams</a> or see the workspace in a guided demo.</p>
            </div>
            <a class="ai-search-button" href="/request-demo">Request a demo <span aria-hidden="true">→</span></a>
        </div>
    </section>
</article>
@endsection
