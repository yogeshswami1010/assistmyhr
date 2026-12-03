@php
    $catalog = [
        'staffing-agencies' => ['name' => 'Staffing Agencies', 'plans' => [
            ['name' => 'Standard', 'monthly' => 250, 'annual_monthly' => 225],
            ['name' => 'Professional', 'monthly' => 350, 'annual_monthly' => 325],
        ]],
        'corporate-hr' => ['name' => 'Corporate HR', 'plans' => [
            ['name' => 'Standard', 'monthly' => 150, 'annual_monthly' => 125],
            ['name' => 'Professional', 'monthly' => 250, 'annual_monthly' => 225],
        ]],
    ];
    $comparison = [
        'Core recruitment' => [
            'Active jobs per organization' => [10, 25, 10, 25],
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
@endphp
@push('styles')
<style>
.staging-pricing { color:#132a4c; background:#f5f8fc; --preview-accent:#2055bd; scroll-margin-top:96px; }
.staging-pricing .preview-hero { padding:clamp(48px,8vw,96px) 24px 32px; text-align:center; background:linear-gradient(180deg,#e9f2ff,#f5f8fc); }
.preview-hero h1 { margin:0; font-size:clamp(34px,5vw,62px); letter-spacing:-.045em; line-height:1.1; }
.preview-hero p { max-width:560px; margin:16px auto 20px; line-height:1.6; color:#40597a; }
.preview-nav { display:flex; flex-wrap:wrap; justify-content:center; gap:10px; }
.preview-nav a { padding:10px 14px; border:1px solid #b9cbe8; border-radius:10px; background:#fff; color:#174489; font-weight:650; }
.preview-content { max-width:1080px; margin:auto; padding:16px 24px 64px; }
.preview-billing { display:flex; justify-content:center; margin:0 auto 24px; border:0; padding:0; }
.preview-billing label { position:relative; padding:9px 14px; background:#fff; border:1px solid #c6d5ec; color:#244a81; cursor:pointer; }
.preview-billing label:first-of-type { border-radius:10px 0 0 10px; }
.preview-billing label:last-of-type { border-radius:0 10px 10px 0; border-left:0; }
.preview-billing label:has(input:checked) { color:#fff; background:var(--preview-accent); border-color:var(--preview-accent); }
.preview-billing label:has(input:focus-visible) { outline:2px solid var(--preview-accent); outline-offset:2px; }
.preview-billing input,.preview-visually-hidden { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip-path:inset(50%); }
.preview-content:has(#preview-billing-monthly:checked) .preview-rate-annual,
.preview-content:has(#preview-billing-annual:checked) .preview-rate-monthly { display:none; }
.preview-category { scroll-margin-top:106px; margin-top:30px; }
.preview-category h2 { margin:0 0 14px; font-size:clamp(23px,3.4vw,34px); }
.preview-cards { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
.preview-card { display:flex; flex-direction:column; min-width:0; padding:clamp(20px,3vw,30px); background:#fff; border:1px solid #d4e0f0; border-radius:17px; }
.preview-card:last-child { border-color:#97b4e4; }
.preview-card h3 { margin:0; font-size:23px; }
.preview-rate { margin:10px 0 0; color:#28486f; }
.preview-rate strong { color:#102d58; font-size:clamp(27px,4vw,39px); letter-spacing:-.04em; }
.preview-rate small { display:block; margin-top:4px; font-size:.84rem; }
.preview-limits { list-style:none; padding:8px 0 0; margin:12px 0 20px; }
.preview-limits li { display:flex; justify-content:space-between; gap:8px; border-bottom:1px solid #e2eaf5; padding:8px 0; }
.preview-card .button { display:inline-flex; align-self:flex-start; margin-top:auto; padding:10px 16px; border-radius:10px; background:var(--preview-accent); color:#fff; font-weight:650; }
.preview-comparison { margin-top:12px; background:#fff; border:1px solid #d4e0f0; border-radius:12px; }
.preview-comparison summary { padding:13px 16px; cursor:pointer; font-weight:650; color:#174489; }
.preview-table-wrap { overflow:auto; }
.preview-table { width:100%; min-width:330px; border-collapse:collapse; text-align:left; font-size:.9rem; }
.preview-table th,.preview-table td { padding:8px 14px; border-bottom:1px solid #e2eaf5; }
.preview-table thead,.preview-table-group { background:#edf4ff; }
.preview-table tbody th { font-weight:550; }
.preview-table-group th { color:#123e78; }
.preview-tax-note { margin-top:18px; text-align:center; color:#40597a; font-size:.87rem; }
@media (max-width:600px) { .preview-cards { grid-template-columns:1fr; } .preview-content { padding-inline:16px; } }
</style>
@endpush
<section class="staging-pricing" id="pricing" aria-labelledby="preview-pricing-title">
    <header class="preview-hero">
        <h1 id="preview-pricing-title">Recruitment plans and pricing</h1>
        <p>Compare Standard and Professional plans for staffing agencies and corporate HR teams.</p>
        <nav class="preview-nav" aria-label="Pricing categories">
            @foreach($catalog as $categoryId => $category)
                <a href="#{{ $categoryId }}">{{ $category['name'] }}</a>
            @endforeach
        </nav>
    </header>

    <div class="preview-content">
        <fieldset class="preview-billing">
            <legend class="preview-visually-hidden">Billing period</legend>
            <label><input id="preview-billing-monthly" type="radio" name="preview_billing" checked>Monthly</label>
            <label><input id="preview-billing-annual" type="radio" name="preview_billing">Annual</label>
        </fieldset>

        @foreach($catalog as $categoryId => $category)
            @php($offset = $loop->index * 2)
            <section class="preview-category" id="{{ $categoryId }}" aria-labelledby="{{ $categoryId }}-title">
                <h2 id="{{ $categoryId }}-title">{{ $category['name'] }}</h2>
                <div class="preview-cards">
                    @foreach($category['plans'] as $plan)
                        @php($column = $offset + $loop->index)
                        <article class="preview-card">
                            <h3>{{ $plan['name'] }}</h3>
                            <p class="preview-rate preview-rate-monthly"><strong>CAD {{ number_format($plan['monthly']) }}</strong> per account / month<small>Billed monthly</small></p>
                            <p class="preview-rate preview-rate-annual"><strong>CAD {{ number_format($plan['annual_monthly']) }}</strong> per account / month<small>Billed annually at CAD {{ number_format($plan['annual_monthly'] * 12) }} per account</small></p>
                            <ul class="preview-limits">
                                @foreach(['Number of Users' => 'Users', 'Active jobs per organization' => 'Active jobs', 'Candidate profiles' => 'Candidate profiles'] as $key => $label)
                                    <li><span>{{ $label }}</span><strong>{{ number_format($comparison['Core recruitment'][$key][$column]) }}</strong></li>
                                @endforeach
                            </ul>
                            <a class="button" href="/request-demo">Request a demo<span class="preview-visually-hidden"> for {{ $category['name'] }} {{ $plan['name'] }}</span></a>
                        </article>
                    @endforeach
                </div>
                <details class="preview-comparison">
                    <summary>Compare {{ $category['name'] }} features</summary>
                    <div class="preview-table-wrap" tabindex="0" role="region" aria-label="{{ $category['name'] }} plan comparison">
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
                                            @for($column = $offset; $column < $offset + 2; $column++)
                                                <td>{{ is_int($values[$column]) ? number_format($values[$column]) : $values[$column] }}</td>
                                            @endfor
                                        </tr>
                                    @endforeach
                                </tbody>
                            @endforeach
                        </table>
                    </div>
                </details>
            </section>
        @endforeach
        <p class="preview-tax-note">Prices are in Canadian dollars and exclude taxes.</p>
    </div>
</section>
