@extends('layouts.marketing-editorial')
@section('title', 'AI Candidate Search Software | AssistMyHR')
@section('description', 'See how AssistMyHR uses natural-language searches to help HR teams find and review relevant candidates in their indexed workspace records.')
@section('canonical-path', '/features/ai-candidate-search/')
@section('heading', 'AI Candidate Search')
@section('intro', 'Describe the skills and experience you need, then review relevant candidates from your AssistMyHR workspace.')
@section('hero-action')
<a class="button" href="/request-demo">Request a demo</a>
@endsection
@section('article')
<section>
    <h2>Search your candidate records in plain language</h2>
    <ol>
        <li>Index relevant CVs in your talent pool.</li>
        <li>Enter a search such as “Web developer in Toronto with Laravel and Vue experience.”</li>
        <li>Open promising results and verify the skills and experience against the original application. Save useful searches for later.</li>
    </ol>
    <div class="editorial-split">
        <figure>
            <img src="/marketing/assets/ai-candidate-search-screenshot.png" loading="lazy" decoding="async" alt="AssistMyHR AI Candidate Search screen with a natural-language search field.">
            <figcaption>Describe the candidate profile you need.</figcaption>
        </figure>
        <figure>
            <img src="/marketing/assets/ai-candidate-results-screenshot.png" width="581" height="671" loading="lazy" decoding="async" alt="Example Web Developer candidate search results showing skills and match scores.">
            <figcaption>Review matching candidates and open their records for more context.</figcaption>
        </figure>
    </div>
</section>
<section class="editorial-callout">
    <h2>What search results can tell you</h2>
    <p>Results depend on which candidate records have been indexed and what those records contain. Missing details can affect relevance. Treat match scores as a starting point and review the source material before making hiring decisions.</p>
    <p>See how search fits into <a href="/solutions/employers/">applicant tracking for employer HR teams</a>.</p>
</section>
@endsection
