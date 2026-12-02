@extends('layouts.marketing-page')

@section('title', 'Recruitment Software for Employer HR Teams | AssistMyHR')
@section('description', 'Organize job postings, applicants, interviews and hiring conversations in AssistMyHR, recruitment software for employer HR teams in Canada.')
@section('body-class', 'marketing-employers')

@push('styles')
<link rel="canonical" href="https://assistmyhr.com/solutions/employers/">
<link rel="stylesheet" href="{{ asset('marketing/employers.css') }}">
@endpush

@section('content')
<article class="employer-page">
    <header class="employer-hero">
        <div class="employer-wrap">
            <nav class="employer-breadcrumb" aria-label="Breadcrumb">
                <a href="/">Home</a><span aria-hidden="true">/</span><span aria-current="page">Employer HR teams</span>
            </nav>
            <div class="employer-hero-grid">
                <div class="employer-hero-copy">
                    <h1>Applicant Tracking for <span>Employer HR Teams</span></h1>
                    <p>Track open roles, applications and interviews in one workspace. Give your team a shared view of who needs a review and what happens next.</p>
                    <div class="employer-actions">
                        <a class="employer-button" href="/request-demo">Request a demo <span aria-hidden="true">→</span></a>
                        <a class="employer-button employer-button-secondary" href="/pricing">View pricing</a>
                    </div>
                </div>
                <figure class="employer-screen">
                    <a href="/marketing/assets/applications-screenshot.png">
                        <img src="/marketing/assets/applications-screenshot.png" width="1921" height="870" fetchpriority="high"
                            alt="AssistMyHR Job Applications screen with filters, job locations and application statuses.">
                    </a>
                    <figcaption><span>Job applications workspace</span><a href="/marketing/assets/applications-screenshot.png">View full size <span aria-hidden="true">↗</span></a></figcaption>
                </figure>
            </div>
        </div>
    </header>

    <section class="employer-wrap employer-section" aria-labelledby="employer-workflow">
        <h2 id="employer-workflow">Organize each stage of hiring</h2>
        <ol class="employer-steps">
            <li><span aria-hidden="true">01</span><h3>Post a job</h3><p>Create an opening and collect applications against that role.</p></li>
            <li><span aria-hidden="true">02</span><h3>Review applicants</h3><p>Open candidate records to review resumes, check stages, and decide who moves forward.</p></li>
            <li><span aria-hidden="true">03</span><h3>Coordinate interviews</h3><p>Schedule interviews and keep candidate conversations alongside the application.</p></li>
            <li><span aria-hidden="true">04</span><h3>Report on progress</h3><p>Review application stages, upcoming interviews, and hiring trends.</p></li>
        </ol>
    </section>

    <section class="employer-insight" aria-labelledby="employer-reporting">
        <div class="employer-wrap employer-insight-grid">
            <div>
                <h2 id="employer-reporting">See where hiring stands</h2>
                <p>Review application volumes and stages before your next hiring meeting. Filter reports by date and export a PDF to share with your team.</p>
                <a class="employer-text-link" href="/features/ai-candidate-search/">Explore AI candidate search <span aria-hidden="true">→</span></a>
            </div>
            <figure class="employer-screen">
                <img src="/marketing/assets/analytics-report-screenshot.png" width="1910" height="870" loading="lazy"
                    alt="AssistMyHR recruiting report with application statuses, monthly totals, and date filters.">
                <figcaption><span>Recruitment analytics report</span><a href="/marketing/assets/analytics-report-screenshot.png">View full size <span aria-hidden="true">↗</span></a></figcaption>
            </figure>
        </div>
    </section>

    <section class="employer-wrap employer-section employer-getting-started" aria-labelledby="employer-setup">
        <div class="employer-setup">
            <h2 id="employer-setup">Set up your workspace</h2>
            <p>Create a workspace, verify your email, and start with one role. Invite team members as you set up your hiring process.</p>
            <p>Paid plans are priced by user seat and billing term.</p>
            <a class="employer-text-link" href="/pricing">Compare plans and trial details <span aria-hidden="true">→</span></a>
        </div>
        <div class="employer-faq">
            <h2>Common questions</h2>
            <details>
                <summary>Can we revisit past applicants?</summary>
                <p>Yes. You can open past candidate records or use <a href="/features/ai-candidate-search/">AI candidate search</a> to find relevant records you’ve indexed.</p>
            </details>
            <details>
                <summary>Can we see the workflow before signing up?</summary>
                <p>Yes. <a href="/request-demo">Request a guided demo</a> and tell us which parts of your hiring process you’d like to see.</p>
            </details>
        </div>
    </section>

    <section class="employer-resources" aria-labelledby="employer-guides">
        <div class="employer-wrap employer-section">
            <h2 id="employer-guides">Hiring guides for HR teams</h2>
            <div class="employer-guide-grid">
                <a href="/guides/organize-hiring-without-spreadsheets/">How HR teams can organize hiring without spreadsheets <span aria-hidden="true">→</span></a>
                <a href="/guides/choosing-hiring-software/">What to check before choosing hiring software <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>

    <section class="employer-wrap employer-section">
        <div class="employer-demo">
            <h2>See AssistMyHR in action</h2>
            <a class="employer-button" href="/request-demo">Request a demo <span aria-hidden="true">→</span></a>
        </div>
    </section>
</article>
@endsection
