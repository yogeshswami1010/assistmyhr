@extends('layouts.marketing-page')

@section('title', 'Applicant Tracking Software for Employers | AssistMyHR')
@section('description', 'See how Canadian HR teams use AssistMyHR to review applications, search past resumes, schedule interviews and share hiring progress with managers.')
@section('body-class', 'marketing-employers')

@push('styles')
<link rel="canonical" href="https://assistmyhr.com/solutions/employers">
<link rel="stylesheet" href="{{ asset('marketing/employers.css') }}?v=2">
@endpush

@section('content')
<article class="employer-page">
    <header class="em-hero">
        <div class="em-wrap em-split">
            <div>
                <p class="em-label">Applicant tracking for employers</p>
                <h1>Keep every hire <span>on track.</span></h1>
                <p class="em-intro">Give HR and hiring managers one place to review applicants, schedule interviews and see who needs a follow-up across every open role.</p>
                <div class="em-actions">
                    <a class="em-primary" href="/request-demo">Request a demo <span aria-hidden="true">&rarr;</span></a>
                    <a class="em-secondary" href="#product-tour">Explore the ATS <span aria-hidden="true">&darr;</span></a>
                </div>
            </div>
            <div class="em-photo">
                <img src="/marketing/assets/employers-hiring-team.jpg" width="1402" height="1122" alt="Two hiring colleagues reviewing a laptop together in a Toronto office." fetchpriority="high">
                <div class="em-event" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/></svg>
                    <div><strong>Interview scheduled</strong>Operations Manager &middot; 10:30 AM</div>
                </div>
            </div>
        </div>
    </header>

    <section id="product-tour" class="em-wrap em-section" aria-labelledby="em-tour-title">
        <div class="em-center">
            <p class="em-label">Inside AssistMyHR</p>
            <h2 id="em-tour-title">Your hiring pipeline at a glance</h2>
        </div>
        <div class="em-options" role="group" aria-label="Explore the workspace" hidden>
            <button type="button" aria-controls="em-applications" aria-pressed="true">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11m6-11v11"/></svg>Applications
            </button>
            <button type="button" aria-controls="em-search" aria-pressed="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>Candidate search
            </button>
            <button type="button" aria-controls="em-reports" aria-pressed="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3v17h17M9 15v-4m5 4V5m5 10V8"/></svg>Reports
            </button>
        </div>
        <div class="em-panel" id="em-applications">
            <div>
                <h3>Know who needs a review</h3>
                <p>When several departments are hiring, filter applications by job, location or stage. Open a profile to read the resume and check the latest notes before you contact the candidate.</p>
                <p>Move shortlisted applicants to the interview stage so the next person reviewing the role can pick up where you left off.</p>
                <a class="em-link" href="/guides/organize-hiring-without-spreadsheets/">Organize hiring without spreadsheets <span aria-hidden="true">&rarr;</span></a>
            </div>
            <a class="em-shot" href="/marketing/assets/applications-screenshot.png">
                <img src="/marketing/assets/applications-screenshot.png" width="1921" height="870" alt="AssistMyHR Job Applications with location filters and application statuses.">
                <span>View full screen <span aria-hidden="true">&#8599;</span></span>
            </a>
        </div>
        <div class="em-panel" id="em-search">
            <div>
                <h3>Revisit strong applicants</h3>
                <p>A candidate you liked last month might be a better fit for an opening today. Search indexed resumes for experience that matters to the new role.</p>
                <p>For a warehouse supervisor, try terms such as inventory control and shift scheduling. Read each resume and earlier notes before deciding who to contact.</p>
                <a class="em-link" href="/features/ai-candidate-search/">Explore AI candidate search <span aria-hidden="true">&rarr;</span></a>
            </div>
            <a class="em-shot" href="/marketing/assets/ai-candidate-results-screenshot.png">
                <img src="/marketing/assets/ai-candidate-results-screenshot.png" loading="lazy" alt="Candidate search results in the AssistMyHR resume database.">
                <span>View full screen <span aria-hidden="true">&#8599;</span></span>
            </a>
        </div>
        <div class="em-panel" id="em-reports">
            <div>
                <h3>Bring the numbers to your hiring meeting</h3>
                <p>Set a date range and review how many people applied and how applications are distributed across stages. A large group awaiting review can prompt a discussion about who has time to help.</p>
                <p>Export a PDF for department leads who need an update before the next meeting.</p>
                <a class="em-link" href="/request-demo">See reporting in a demo <span aria-hidden="true">&rarr;</span></a>
            </div>
            <a class="em-shot" href="/marketing/assets/analytics-report-screenshot.png">
                <img src="/marketing/assets/analytics-report-screenshot.png" width="1910" height="870" loading="lazy" alt="Recruitment analytics report with monthly totals and application statuses.">
                <span>View full screen <span aria-hidden="true">&#8599;</span></span>
            </a>
        </div>
    </section>

    <section class="em-example" aria-labelledby="em-example-title">
        <div class="em-wrap em-section em-columns">
            <div>
                <p class="em-label">A hiring example</p>
                <h2 id="em-example-title">Hiring an operations manager in Toronto</h2>
                <p>HR owns the search. The site director makes the final decision. Here&rsquo;s how they can work together from the first application to the offer.</p>
                <a class="em-link" href="/request-demo">Walk through your own hiring process <span aria-hidden="true">&rarr;</span></a>
            </div>
            <ol class="em-steps">
                <li><h3>Open the role</h3><p>HR posts the job with the Toronto location, shift requirements and team responsibilities. Applications collect under the same opening.</p></li>
                <li><h3>Build a shortlist together</h3><p>HR reviews resumes for supervisory experience. The director adds questions about staffing levels and shift coverage to the candidate notes.</p></li>
                <li><h3>Coordinate the interviews</h3><p>HR schedules time with the director and each finalist. Interviewers can review earlier notes and record what they learned after each conversation.</p></li>
                <li><h3>Close the loop</h3><p>Once the director selects a finalist, HR updates the hiring stage, prepares an offer and follows up with the other applicants.</p></li>
            </ol>
        </div>
    </section>

    <section class="em-wrap em-section em-columns" aria-labelledby="em-questions">
        <div>
            <p class="em-label">Getting started</p>
            <h2 id="em-questions">Questions from HR teams</h2>
            <a class="em-link" href="/guides/choosing-hiring-software/">How to evaluate hiring software <span aria-hidden="true">&rarr;</span></a>
        </div>
        <div class="em-faq">
            <details open>
                <summary>Can we start with one job?</summary>
                <p>Yes. <a href="/register">Create a workspace</a>, verify your email and add one open role. Invite the hiring manager and agree on the stages you want to use before bringing in other departments.</p>
            </details>
            <details>
                <summary>How do we manage hiring across locations?</summary>
                <p>Give each opening its location. Filter the applications list by location and job to review one site at a time, even when several sites are recruiting for the same position.</p>
            </details>
            <details>
                <summary>Can we find someone who applied to a different role?</summary>
                <p>Yes. Review previous applications in the candidate database or search indexed resumes. Check past conversations and confirm the candidate is interested before scheduling another interview.</p>
            </details>
            <details>
                <summary>How is pricing calculated?</summary>
                <p>Paid plans are priced by user seat and billing term. Count the people who need access, then <a href="/pricing">compare monthly and annual pricing</a> for your team.</p>
            </details>
            <details>
                <summary>What should we bring to a demo?</summary>
                <p>Bring a sample job description, the stages you use today and one question your hiring managers often ask. The team can walk through that scenario using example candidate records.</p>
            </details>
        </div>
    </section>
</article>
@endsection

@push('scripts')
<script>
(() => {
    const controls = document.querySelector('.em-options');
    const buttons = controls.querySelectorAll('button');
    function show(selected) {
        for (const button of buttons) {
            const active = button === selected;
            button.setAttribute('aria-pressed', String(active));
            document.getElementById(button.getAttribute('aria-controls')).hidden = !active;
        }
    }
    buttons.forEach(button => button.addEventListener('click', () => show(button)));
    show(buttons[0]);
    controls.hidden = false;
})();
</script>
@endpush
