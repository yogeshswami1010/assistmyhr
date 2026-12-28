@php
    $catalog = [
        'staffing-agencies' => ['name' => 'Staffing Agencies', 'plans' => [
            ['name' => 'Standard', 'monthly' => 250, 'annual' => 2700],
            ['name' => 'Professional', 'monthly' => 350, 'annual' => 3900],
        ]],
        'corporate-hr' => ['name' => 'Corporate HR', 'plans' => [
            ['name' => 'Standard', 'monthly' => 150, 'annual' => 1500],
            ['name' => 'Professional', 'monthly' => 250, 'annual' => 2700],
        ]],
    ];
    $comparison = [
        'Core recruitment' => [
            'Active jobs per organization' => [15, 40, 10, 30],
            'Number of Users' => [3, 5, 3, 5],
            'Applicant tracking system' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Candidate profiles' => [5000, 10000, 5000, 10000],
            '10+ job board integrations' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Searchable Candidate Database' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Resume parsing' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Branded career page' => ['No', 'Yes', 'No', 'Yes'],
            'Interview scheduling' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Applicant Notes' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Custom Hiring Pipeline' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Knockout Questions' => ['No', 'Yes', 'No', 'Yes'],
            'Email integration' => ['Yes', 'Yes', 'Yes', 'Yes'],
        ],
        'AI and automation' => [
            'AI candidate matching' => ['No', 'Yes', 'No', 'Yes'],
            'AI candidate ranking' => ['No', 'Yes', 'No', 'Yes'],
            'AI-powered candidate search' => ['No', 'Yes', 'No', 'Yes'],
            'AI-generated assessments' => ['No', 'Yes', 'No', 'Yes'],
            'Automated resume inbox' => ['No', 'Yes', 'No', 'Yes'],
            'Workflow automation' => ['No', 'Yes', 'No', 'Yes'],
            'AI usage allowance' => ['Basic', 'Standard', 'Basic', 'Standard'],
        ],
        'Staffing agency features' => [
            'Client database' => ['Yes', 'Yes', 'N/A', 'N/A'],
            'Client contacts' => ['Yes', 'Yes', 'N/A', 'N/A'],
            'Candidate submissions' => ['Yes', 'Yes', 'N/A', 'N/A'],
            'Client Feedback' => ['Yes', 'Yes', 'N/A', 'N/A'],
            'Client portal' => ['No', 'Yes', 'N/A', 'N/A'],
            'Placement tracking' => ['No', 'Yes', 'N/A', 'N/A'],
            'Client-specific reporting' => ['No', 'Yes', 'N/A', 'N/A'],
        ],
        'Communication and reporting' => [
            'Bulk email' => ['No', 'Yes', 'No', 'Yes'],
            'E-signatures' => [10, 25, 20, 30],
            'Phone number for outbound calls' => ['No', 'Yes', 'No', 'Yes'],
            'Team Chat' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'SMS integration' => ['No', 'Yes', 'No', 'Yes'],
            'Recruitment dashboard' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Standard reports' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'PDF reports' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Advanced analytics' => ['No', 'Yes', 'Yes', 'Yes'],
            'Custom reporting' => ['No', 'Yes', 'Yes', 'Yes'],
            'Third-party integrations' => ['Basic', 'Selected', 'Basic', 'Selected'],
        ],
        'Security and support' => [
            'Data encryption' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Regular backups' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Role-based permissions' => ['Yes', 'Yes', 'Yes', 'Yes'],
            'Technical support' => ['Standard', 'Priority', 'Standard', 'Priority'],
            'Data migration assistance' => ['Paid', 'Free', 'Paid', 'Free'],
        ],
    ];

    if (isset($packages) && $packages->isNotEmpty()) {
        $column = 0;
        foreach ($catalog as $key => $group) {
            foreach ($group['plans'] as $index => $entry) {
                $prefix = 'account-'.$key.'-'.strtolower($entry['name']).'-';
                foreach (['monthly', 'annual'] as $cycle) {
                    $record = $packages->get($prefix.$cycle);
                    $visible = $record?->enabled && $record->public;
                    $catalog[$key]['plans'][$index][$cycle] = $visible ? $record->price : null;
                }
                $limits = $packages->get($prefix.'monthly') ?? $packages->get($prefix.'annual');
                if ($limits) {
                    $comparison['Core recruitment']['Number of Users'][$column] = $limits->max_users;
                    $comparison['Core recruitment']['Active jobs per organization'][$column] = $limits->max_jobs;
                    $comparison['Core recruitment']['Candidate profiles'][$column] = $limits->max_candidates;
                }
                $column++;
            }
        }
    }

    $planHighlights = [
        'staffing-agencies' => [
            ['Applicant tracking system', 'Resume parsing', 'Interview scheduling', 'Client database'],
            ['Branded career page', 'AI-powered candidate search', 'Workflow automation', 'Client portal'],
        ],
        'corporate-hr' => [
            ['Applicant tracking system', 'Resume parsing', 'Interview scheduling', 'Advanced analytics'],
            ['Branded career page', 'AI-powered candidate search', 'Workflow automation', 'SMS integration'],
        ],
    ];
    $comparisonHighlights = $comparison['Core recruitment'] + $comparison['AI and automation']
        + $comparison['Staffing agency features'] + $comparison['Communication and reporting'];
    $keyFeatures = ['Number of Users', 'Active jobs per organization', 'Candidate profiles', 'E-signatures',
        'Branded career page', 'AI-powered candidate search', 'Workflow automation', 'SMS integration'];
@endphp

@push('styles')
<style>
.pricing-catalog { --ink:#132744; --muted:#4d6280; --blue:#2258bc; --border:#d7e2f0; --surface:#fff; background:#f5f8fc; color:var(--ink); }
.pricing-catalog .preview-shell { width:min(100% - 40px, 1024px); margin:auto; }
.pricing-catalog .preview-hero {
    padding:clamp(44px,6vw,80px) 0 clamp(38px,5vw,64px);
    border-bottom:1px solid var(--border);
    background:radial-gradient(ellipse at top, #e8f1ff, #f5f8fc 72%);
    text-align:center;
}
.preview-hero h1 { margin:0; color:var(--ink); font-size:clamp(34px,5vw,56px); line-height:1.1; letter-spacing:-.045em; text-wrap:balance; }
.preview-hero h1 span { color:var(--blue); }
.preview-hero p { margin:12px auto 0; max-width:530px; color:var(--muted); font-size:clamp(14px,1.6vw,16px); line-height:1.6; text-wrap:balance; }
.preview-body { padding:24px 0 64px; }
.preview-controls { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:end; gap:20px; margin-bottom:24px; }
.preview-controls fieldset { min-width:0; border:0; padding:0; margin:0; }
.preview-controls legend { margin:0 0 7px; padding:0; color:var(--muted); font-size:13px; font-weight:700; }
.preview-options { display:inline-flex; flex-wrap:wrap; gap:3px; border:1px solid var(--border); padding:3px; border-radius:12px; background:#eaf0f9; }
.preview-options label { display:block; position:relative; margin:0; padding:8px 12px; border-radius:8px; color:var(--ink); cursor:pointer; font-size:14px; font-weight:650; }
.preview-options label:has(input:checked) { background:#fff; color:#194da8; box-shadow:0 1px 4px #19345222; }
.preview-options label:has(input:focus-visible),.pricing-catalog :is(a,summary):focus-visible { outline:2px solid var(--blue); outline-offset:3px; }
.preview-options input,.preview-sr-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip-path:inset(50%); white-space:nowrap; }
.preview-body:has(#preview-audience-staffing-agencies:checked) #preview-corporate-hr,
.preview-body:has(#preview-audience-corporate-hr:checked) #preview-staffing-agencies,
.preview-body:has(#preview-billing-monthly:checked) .preview-rate-annual,
.preview-body:has(#preview-billing-annual:checked) .preview-rate-monthly { display:none; }
.preview-category + .preview-category { margin-top:36px; }
.preview-category h2 { font-size:clamp(22px,3vw,30px); letter-spacing:-.025em; margin:0 0 14px; }
.preview-cards { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
.preview-card { display:flex; flex-direction:column; min-width:0; padding:clamp(18px,3vw,28px); background:var(--surface); border:1px solid var(--border); border-radius:16px; box-shadow:0 6px 22px #20395d0a; }
.preview-card-pro { border-top:4px solid var(--blue); padding-top:calc(clamp(18px,3vw,28px) - 3px); }
.preview-card-heading { display:flex; flex-wrap:wrap; align-items:center; gap:6px 12px; }
.preview-card h3 { font-size:24px; margin:0; letter-spacing:-.025em; }
.preview-popular { display:inline-flex; align-items:center; gap:5px; flex:none; margin-inline-start:auto; padding:4px 10px; border-radius:999px; background:var(--blue); color:#fff; font-size:11px; font-weight:750; line-height:1.4; }
.preview-popular span { font-size:13px; line-height:1; }
.preview-card-purpose { margin:5px 0 14px; color:var(--muted); font-size:14px; }
.preview-rate { display:flex; flex-wrap:wrap; align-items:baseline; gap:2px 8px; margin:0 0 14px; color:var(--muted); font-size:13px; }
.preview-rate strong { font-size:clamp(29px,4vw,41px); line-height:1; letter-spacing:-.04em; color:var(--ink); }
.preview-rate small { flex-basis:100%; font-size:12px; }
.preview-limits { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:6px; margin:0 0 16px; padding:0; list-style:none; }
.preview-limits li { padding:8px 7px; color:var(--muted); background:#eef3fa; border-radius:8px; text-align:center; font-size:11px; }
.preview-limits strong { display:block; color:var(--ink); font-size:17px; }
.preview-includes { margin:0 0 7px; font-size:13px; font-weight:750; }
.preview-highlights { display:grid; gap:7px; margin:0 0 18px; padding:0; list-style:none; font-size:14px; }
.preview-highlights li { display:flex; align-items:baseline; gap:8px; }
.preview-check { color:#16734d; font-weight:800; }
.preview-card a.preview-cta { align-self:flex-start; margin-top:auto; padding:9px 14px; border:1px solid #adc4eb; border-radius:9px; color:#194da8; font-size:14px; font-weight:700; text-decoration:none; }
.preview-card-pro a.preview-cta { background:var(--blue); border-color:var(--blue); color:#fff; }
.preview-card a.preview-cta:hover { text-decoration:underline; }
.preview-feature-section { margin-top:26px; }
.preview-table-wrap { overflow:auto; background:#fff; border:1px solid var(--border); border-radius:12px; }
.preview-table { width:100%; min-width:300px; border-collapse:collapse; table-layout:fixed; text-align:left; font-size:13px; }
.preview-table th:first-child { width:52%; }
.preview-table :is(th,td) { padding:9px 12px; border-bottom:1px solid #e5edf6; overflow-wrap:anywhere; }
.preview-table tbody th { font-weight:550; }
.preview-table thead,.preview-table-group { background:#edf3fc; color:#204779; }
.preview-table tbody tr:last-child :is(th,td) { border-bottom:0; }
.preview-feature-icon { font:750 18px/1 system-ui,sans-serif; }
.preview-feature-included { color:#16734d; }
.preview-feature-excluded { color:#b42318; }
.preview-comparison { margin-top:12px; }
.preview-comparison summary { padding:11px 0; cursor:pointer; color:#194da8; font-size:14px; font-weight:700; }
.preview-tax-note { margin:14px 0 0; color:var(--muted); font-size:12px; }
@media (max-width:620px) {
    .pricing-catalog .preview-shell { width:calc(100% - 28px); }
    .preview-cards { grid-template-columns:1fr; }
    .preview-controls { gap:12px; }
    .preview-table :is(th,td) { padding:8px; }
}
</style>
@endpush

<section class="pricing-catalog" id="pricing" aria-labelledby="preview-pricing-title">
    <header class="preview-hero">
        <div class="preview-shell">
            <h1 id="preview-pricing-title">Pricing for <span>your hiring team</span></h1>
            <p>Compare Standard and Professional plans for staffing agencies and corporate HR teams.</p>
        </div>
    </header>

    <div class="preview-shell preview-body">
        <div class="preview-controls">
            <fieldset>
                <legend>Team type</legend>
                <div class="preview-options">
                    @foreach($catalog as $categoryId => $category)
                        <label><input type="radio" name="preview_audience" id="preview-audience-{{ $categoryId }}" @checked($loop->first)>{{ $category['name'] }}</label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset>
                <legend>Billing period</legend>
                <div class="preview-options">
                    <label><input id="preview-billing-monthly" type="radio" name="preview_billing" checked>Monthly</label>
                    <label><input id="preview-billing-annual" type="radio" name="preview_billing">Annual</label>
                </div>
            </fieldset>
        </div>

        @foreach($catalog as $categoryId => $category)
            @php($offset = $loop->index * 2)
            <section class="preview-category" id="preview-{{ $categoryId }}" aria-labelledby="preview-{{ $categoryId }}-title">
                <h2 id="preview-{{ $categoryId }}-title">{{ $category['name'] }} plans</h2>
                <div class="preview-cards">
                    @foreach($category['plans'] as $index => $plan)
                        @php($column = $offset + $index)
                        <article @class(['preview-card', 'preview-card-pro' => $index === 1])>
                            <div class="preview-card-heading">
                                <h3>{{ $plan['name'] }}</h3>
                                @if($plan['name'] === 'Professional')
                                    <span class="preview-popular"><span aria-hidden="true">✦</span> Most Popular</span>
                                @endif
                            </div>
                            <p class="preview-card-purpose">{{ $index === 0 ? 'Core recruiting tools' : 'Expanded limits, AI, and automation' }}</p>
                            <p class="preview-rate preview-rate-monthly">
                                @if(isset($plan['monthly']))
                                <strong>CAD {{ number_format($plan['monthly'], 2) }}</strong> per account / month
                                <small>Billed monthly</small>
                                @else Unavailable @endif
                            </p>
                            <p class="preview-rate preview-rate-annual">
                                @if(isset($plan['annual']))
                                <strong>CAD {{ number_format($plan['annual'], 2) }}</strong> per account / year
                                <small>Equivalent to CAD {{ number_format($plan['annual'] / 12, 2) }} per month, billed annually</small>
                                @else Unavailable @endif
                            </p>
                            <ul class="preview-limits" aria-label="Account limits">
                                @foreach(['Number of Users' => 'Users', 'Active jobs per organization' => 'Active jobs', 'Candidate profiles' => 'Candidate profiles'] as $key => $label)
                                    <li><strong>{{ number_format($comparison['Core recruitment'][$key][$column]) }}</strong>{{ $label }}</li>
                                @endforeach
                            </ul>
                            <p class="preview-includes">{{ $index === 0 ? 'Included in Standard' : 'Professional adds' }}</p>
                            <ul class="preview-highlights">
                                @foreach($planHighlights[$categoryId][$index] as $highlight)
                                    <li><span class="preview-check" aria-hidden="true">✓</span>{{ $highlight }}</li>
                                @endforeach
                            </ul>
                            <a class="preview-cta" href="{{ route('register', ['workspace_category' => $categoryId]) }}">Start free trial<span class="preview-sr-only"> for {{ $category['name'] }}</span></a>
                        </article>
                    @endforeach
                </div>
                <p class="preview-tax-note">Free trials start on Professional. Prices are in Canadian dollars per account and exclude taxes.</p>

                <div class="preview-feature-section">
                    <h2>Key differences</h2>
                    <div class="preview-table-wrap" tabindex="0" role="region" aria-label="{{ $category['name'] }} key plan differences">
                        <table class="preview-table">
                            <thead><tr><th scope="col">Feature</th><th scope="col">Standard</th><th scope="col">Professional</th></tr></thead>
                            <tbody>
                                @foreach($keyFeatures as $feature)
                                    <tr>
                                        <th scope="row">{{ $feature }}</th>
                                        @foreach(array_slice($comparisonHighlights[$feature], $offset, 2) as $value)
                                            @include('saas.pricing-feature-value', ['value' => $value])
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <details class="preview-comparison">
                        <summary>View full feature comparison</summary>
                        <div class="preview-table-wrap" tabindex="0" role="region" aria-label="{{ $category['name'] }} full plan comparison">
                            <table class="preview-table">
                                <thead><tr><th scope="col">Feature</th><th scope="col">Standard</th><th scope="col">Professional</th></tr></thead>
                                @foreach($comparison as $group => $features)
                                    @if($categoryId === 'corporate-hr' && $group === 'Staffing agency features')
                                        @continue
                                    @endif
                                    <tbody>
                                        <tr class="preview-table-group"><th scope="rowgroup" colspan="3">{{ $group }}</th></tr>
                                        @foreach($features as $feature => $values)
                                            <tr>
                                                <th scope="row">{{ $feature }}</th>
                                                @foreach(array_slice($values, $offset, 2) as $value)
                                                    @include('saas.pricing-feature-value', ['value' => $value])
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                @endforeach
                            </table>
                        </div>
                    </details>
                </div>
            </section>
        @endforeach
    </div>
</section>
