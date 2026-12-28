<style>
.subscription-page { background:#eef2f8; padding:20px; border-radius:16px; }
.subscription-page h1 { font-size:25px; font-weight:800; margin:0; }
.subscription-page h1 span { color:#2563eb; }
.subscription-page h2 { font-size:17px; margin:0 0 5px; }
.subscription-page p { margin:0; }
.subscription-header,.subscription-summary,.subscription-renewal { display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
.subscription-header { justify-content:space-between; }
.subscription-workspace-details { display:flex; flex-wrap:wrap; gap:8px; margin:0; }
.subscription-workspace-details > div { min-width:0; padding:7px 12px; border:1px solid #dce6f5; border-radius:8px; background:#fff; }
.subscription-workspace-details dt { color:#475569; font-size:11px; font-weight:600; }
.subscription-workspace-details dd { margin:2px 0 0; color:#10264b; font-size:13px; font-weight:750; }
.subscription-workspace-details .subscription-package { border-color:#cadcfb; background:#edf4ff; }
.subscription-workspace-details .subscription-package dd { color:#2047a0; }
.subscription-summary { background:#10264b; color:#fff; padding:13px 16px; border-radius:10px; margin:16px 0; }
.subscription-summary .summary-chip { background:#eff6ff; color:#2047a0; border-radius:20px; padding:4px 10px; font-size:11px; font-weight:800; }
.subscription-summary .summary-active { background:#dcfce7; color:#166534; }
.subscription-summary .summary-paused { background:#ffe4e6; color:#9f1239; }
.subscription-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; margin-bottom:14px; }
.subscription-stack { display:grid; gap:14px; }
.subscription-page .subscription-card { background:#fff; padding:16px; border:1px solid #e1e7f0; border-radius:12px; min-width:0; }
.subscription-page .billing-option { display:flex; align-items:center; gap:12px; margin:10px 0 0; padding:12px; border:1px solid #dce4ef; border-radius:10px; cursor:pointer; color:#1a1e2e; }
.subscription-page .billing-option:has(input:checked) { background:#edf4ff; border-color:#2563eb; }
.subscription-page .billing-option input { width:auto; margin:0; accent-color:#2563eb; }
.subscription-page .billing-price { margin-inline-start:auto; text-align:end; font-size:15px; }
.subscription-page .billing-note { background:#edf4ff; padding:9px 12px; border-radius:8px; color:#2047a0; margin-top:12px; }
.subscription-metrics { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; margin-top:12px; }
.subscription-metrics strong,.subscription-metrics small { display:block; }
.subscription-metrics strong { font-size:17px; }
.subscription-icon { display:inline-flex; padding:4px 7px; border-radius:8px; background:#edf4ff; color:#2563eb; margin-bottom:4px; }
.subscription-features { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:7px; list-style:none; padding:0; margin:10px 0 0; }
.subscription-features li::before { content:'✓'; color:#15803d; margin-inline-end:6px; }
.subscription-renewal { margin-bottom:14px; }
.subscription-renewal > div:first-child { flex:1 1 220px; }
.subscription-renewal .renewal-message { flex:2 1 280px; }
.subscription-page .renewal-message label { margin:0 0 5px; }
.subscription-page .renewal-message textarea { min-height:64px; resize:vertical; }
.subscription-page .button { margin:0; }
.subscription-page .subscription-checkout { display:grid; grid-template-columns:minmax(0,1fr) minmax(260px,360px); align-items:start; gap:24px; padding:24px; margin-bottom:14px; }
.checkout-details { display:grid; gap:16px; }
.checkout-details h2 { font-size:20px; }
.checkout-seats { width:100%; max-width:240px; }
.subscription-page .checkout-seats label { display:block; margin:0 0 6px; }
.subscription-page .checkout-seats input { margin:0; }
.checkout-auto-renew { padding-top:14px; border-top:1px solid #e1e7f0; }
.subscription-page .checkout-auto-renew label { display:flex; align-items:flex-start; gap:9px; margin:0 0 4px; }
.subscription-page .checkout-auto-renew input { width:auto; margin:3px 0 0; accent-color:#2563eb; }
.subscription-page .checkout-auto-renew p { margin-inline-start:22px; font-size:13px; }
.checkout-total { display:grid; gap:12px; padding:18px; background:#f5f8ff; border:1px solid #dce6f8; border-radius:12px; }
.checkout-total-label { color:#475569; font-size:13px; font-weight:700; }
.checkout-total-amount { display:block; color:#10264b; font-size:26px; font-weight:800; font-variant-numeric:tabular-nums; overflow-wrap:anywhere; }
.checkout-breakdown { color:#475569; font-size:13px; }
.subscription-page .checkout-total .button { width:100%; }
.subscription-page .checkout-total .button:disabled { opacity:.65; cursor:not-allowed; }
.subscription-page .checkout-provider { text-align:center; color:#475569; font-size:12px; }
.checkout-status { color:#334155; font-size:13px; overflow-wrap:anywhere; }
.checkout-status:empty { display:none; }
.subscription-page .recent-request { margin-top:10px; padding-top:10px; border-top:1px solid #e1e7f0; white-space:pre-wrap; overflow-wrap:anywhere; }
@media (max-width:800px) { .subscription-grid { grid-template-columns:1fr; } }
@media (max-width:650px) {
    .subscription-page .subscription-checkout { grid-template-columns:1fr; gap:16px; padding:16px; }
    .checkout-seats { max-width:none; }
}
@media (max-width:480px) { .subscription-metrics,.subscription-features { grid-template-columns:repeat(2,minmax(0,1fr)); } }
</style>

@php
    $subscription = $tenant->subscription;
    $plan = $subscription?->plan;
    $hasAccess = $tenant->hasAccess();
    $canManageBilling = auth()->user()->cans('manage_settings');
    $canRequest = $canManageBilling && $plans->isNotEmpty();
    $inSupportMode = session()->has('support_access');
    $showCheckout = $canRequest && $subscription && $tenant->status === 'active' && config('helcim.api_token');
    $selectedPlan = old('plan_id', $plans->firstWhere('id', $plan?->id)?->id ?? $plans->first()?->id);
@endphp

<header class="subscription-header">
    <div>
        <p class="muted">Manage your subscription and review workspace usage.</p>
        <h1>Workspace: <span>{{ $tenant->name }}</span></h1>
    </div>
    <dl class="subscription-workspace-details" aria-label="Workspace details">
        <div>
            <dt>Team type</dt>
            <dd>{{ \App\Saas\Tenant::WORKSPACE_CATEGORIES[$tenant->workspace_category] ?? 'Not specified' }}</dd>
        </div>
        <div class="subscription-package">
            <dt>Package</dt>
            <dd>{{ ucfirst($tenant->package_tier ?? \App\Saas\Tenant::DEFAULT_PACKAGE) }}</dd>
        </div>
    </dl>
</header>

@php
    $expired = $subscription?->status === 'expired' || ($subscription?->expires_at && !$subscription->expires_at->isFuture());
    $planStatus = $expired ? 'Expired' : ($hasAccess ? ucfirst($subscription->status) : 'Paused');
@endphp
<section class="subscription-summary" aria-label="Current plan">
    <span class="summary-chip">{{ $subscription?->status === 'trialing' ? 'TRIAL PERIOD' : 'CURRENT PLAN' }}</span>
    <strong>{{ $subscription?->status === 'trialing' ? '30-day free trial · Up to 3 users' : ($plan?->name ?? 'No plan') }}</strong>
    <span class="summary-chip {{ $hasAccess ? 'summary-active' : 'summary-paused' }}">{{ $subscription ? $planStatus : 'Unavailable' }}</span>
    <span>{{ $subscription?->expires_at ? ($expired ? 'Expired ' : 'Expires ').$subscription->expires_at->format('d M Y') : 'No expiry' }}</span>
</section>
@if(!$hasAccess)
    <div class="notice error" role="status">
        <strong>{{ $expired ? 'Your plan has expired.' : 'Workspace access is paused.' }}</strong>
        @if($canRequest)
            @if($showCheckout)
                {{ $inSupportMode ? 'The client can renew this plan from their own session.' : 'Select a plan below and pay by card to renew your access.' }}
            @else
                Select a plan below and request renewal to restore ATS access after approval.
            @endif
        @else
            Ask your workspace administrator to request renewal so your team can regain ATS access.
        @endif
    </div>
@endif

<div class="subscription-grid">
    <section class="subscription-card" aria-labelledby="billing-title">
        <h2 id="billing-title">{{ $subscription?->status === 'trialing' ? 'Upgrade your trial' : 'Choose your billing' }}</h2>
        @if($subscription?->status === 'trialing')
            <p class="billing-note">Your trial includes up to 3 users for 30 days. {{ $showCheckout ? 'You can purchase a paid plan anytime.' : 'You can request a paid plan anytime.' }}</p>
        @endif
        <p class="muted">Select a plan for your workspace.</p>
        @forelse($plans as $availablePlan)
            <label class="billing-option">
                <input type="radio" name="plan_id" value="{{ $availablePlan->id }}" @checked((string) $selectedPlan === (string) $availablePlan->id)
                    data-included="{{ $availablePlan->package() ? $availablePlan->max_users : '' }}" data-plan-name="{{ $availablePlan->name }}" data-unit-price="{{ $availablePlan->price }}" data-currency="{{ $availablePlan->currency }}" data-duration="{{ $availablePlan->durationDays() }}"
                    @if($canRequest) form="subscription-request" required @else disabled @endif>
                <strong>{{ $availablePlan->name }}</strong>
                <strong class="billing-price">{{ $availablePlan->currency }} {{ number_format($availablePlan->price, 2) }}<small> per {{ $availablePlan->package() ? 'account' : 'user' }} / {{ $availablePlan->durationDays() }} days</small></strong>
            </label>
        @empty
            <p class="billing-note">No public plans are available. Contact the platform administrator to renew.</p>
        @endforelse
    </section>

    <div class="subscription-stack">
        <section class="subscription-card" aria-labelledby="usage-title">
            <h2 id="usage-title">Workspace usage</h2>
            <p class="muted">Your current usage against this plan's limits.</p>
            <div class="subscription-metrics">
                @foreach([['Team members', $usage['users'], $subscription?->userLimit(), '', 'fa-users'], [$plan?->package() ? 'Active jobs' : 'Stored jobs', $usage['jobs'], $plan?->max_jobs, '', 'fa-briefcase'], ['Candidates', $usage['candidates'], $plan?->max_candidates, '', 'fa-user'], ['Storage', $usage['storage_bytes'] / 1048576, $plan?->storage_mb, ' MB', 'fa-database']] as [$label, $used, $limit, $unit, $icon])
                    <div>
                        <span class="subscription-icon" aria-hidden="true"><i class="fa {{ $icon }}"></i></span>
                        <div>{{ $label }}</div>
                        <strong>{{ number_format($used, $unit ? 1 : 0) }}{{ $unit }}</strong>
                        <small class="muted">/ {{ $limit !== null ? number_format($limit).$unit : 'Unlimited' }}</small>
                    </div>
                @endforeach
            </div>
        </section>
        <section class="subscription-card" aria-labelledby="subscription-features">
            <h2 id="subscription-features">Workspace features</h2>
            <ul class="subscription-features">
                @foreach(['Applicant Tracking System (ATS)', 'Candidate Marketing & Sourcing', 'Candidate Database & CRM', 'AI Search & Matching', 'Job Posting & Distribution', 'Team Collaboration'] as $feature)
                    <li>{{ $feature }}</li>
                @endforeach
            </ul>
        </section>
    </div>
</div>

@if($canRequest)
    <form id="subscription-request" class="subscription-card {{ $showCheckout ? 'subscription-checkout' : 'subscription-renewal' }}" method="post"
        action="{{ tenant_route($showCheckout ? 'saas.billing.checkout' : 'saas.request-plan') }}" aria-labelledby="renewal-title">
        @csrf
        <div class="{{ $showCheckout ? 'checkout-details' : '' }}">
            <div>
                <h2 id="renewal-title">{{ $showCheckout ? 'Subscription checkout' : 'Request a renewal or plan change' }}</h2>
                <p class="muted">The user count includes the workspace owner. Account packages have a fixed price.</p>
            </div>
            <div class="{{ $showCheckout ? 'checkout-seats' : '' }}">
                <label for="seat-count">Total user seats</label>
                <input id="seat-count" name="seat_count" type="number" min="{{ max(1, $usage['users']) }}" max="100000" required value="{{ old('seat_count', max(1, $usage['users'], $subscription?->seat_count ?? 0)) }}">
            </div>
            @if($showCheckout && config('helcim.auto_renewal'))
                <div class="checkout-auto-renew">
                    <label for="subscription-auto-renew">
                        <input type="checkbox" id="subscription-auto-renew" aria-describedby="subscription-renewal-terms" @disabled($inSupportMode)>
                        Automatically renew using this card
                    </label>
                    <p id="subscription-renewal-terms" class="muted">The same total is charged each term, starting when this paid term ends. You can turn this off from this page.</p>
                </div>
            @endif
            @unless($showCheckout)
                <p id="subscription-total" role="status"></p>
            @endunless
        </div>
        @if($showCheckout)
            <div class="checkout-total">
                <div role="status" aria-atomic="true">
                    <span class="checkout-total-label">Total due today</span>
                    <strong id="subscription-total" class="checkout-total-amount"></strong>
                    <p id="subscription-breakdown" class="checkout-breakdown"></p>
                </div>
                <button class="button" type="submit" id="subscription-pay" data-confirm="{{ tenant_route('saas.billing.confirm') }}" @disabled($inSupportMode)>
                    {{ $subscription->status === 'trialing' ? 'Buy plan' : 'Pay by card' }}
                </button>
                <p class="checkout-provider">{{ $inSupportMode ? 'The client can pay from their own account.' : 'Secure checkout powered by Helcim' }}</p>
                <p id="subscription-payment-status" class="checkout-status" role="status"></p>
            </div>
        @else
            <div class="renewal-message">
                <label for="reason">Describe your request</label>
                <textarea id="reason" name="reason" required maxlength="1000" placeholder="Renew my subscription, change plans, add users…">{{ old('reason') }}</textarea>
            </div>
            <button class="button" type="submit">{{ $hasAccess ? 'Send request →' : 'Request renewal →' }}</button>
        @endif
    </form>
@endif

@if(($billingRenewal ?? null) && $canManageBilling)
    <section class="subscription-card">
        <h2>Automatic renewal</h2>
        @if($subscription?->expires_at && $billingRenewal->attempted_expiry?->eq($subscription->expires_at))
            <p>The last renewal attempt has not been confirmed. Contact support before paying again.</p>
        @elseif(config('helcim.auto_renewal') && $tenant->status === 'active' && $subscription?->expires_at
            && (int) $billingRenewal->consentPayment?->plan_id === (int) $subscription->plan_id
            && $billingRenewal->consentPayment?->seat_count === $subscription->seat_count)
            <p>Scheduled for {{ $subscription->expires_at->format('d M Y H:i') }} UTC.</p>
        @else
            <p>Automatic renewal is paused.</p>
        @endif
        @unless($inSupportMode)
            <form method="post" action="{{ tenant_route('saas.billing.stop-renewal') }}">
                @csrf
                <button class="button" type="submit">Turn off automatic renewal</button>
            </form>
        @endunless
    </section>
@endif

<script>
(() => {
    const seats = document.getElementById('seat-count');
    const total = document.getElementById('subscription-total');
    const breakdown = document.getElementById('subscription-breakdown');
    if (!seats || !total) return;
    const update = () => {
        const plan = document.querySelector('input[name="plan_id"]:checked');
        const included = Number(plan?.dataset.included);
        seats.readOnly = !!included;
        if (included) seats.value = included;
        const tooSmall = included && included < Number(seats.min);
        const submit = document.querySelector('#subscription-request button[type=submit]');
        if (submit && tooSmall && !submit.disabled) {
            submit.dataset.capacityBlocked = '1';
            submit.disabled = true;
        } else if (submit?.dataset.capacityBlocked && !tooSmall) {
            delete submit.dataset.capacityBlocked;
            submit.disabled = false;
        }
        seats.setCustomValidity(tooSmall ? 'Choose a package with more users.' : '');
        if (tooSmall) {
            total.textContent = 'This package has too few users.';
            if (breakdown) breakdown.textContent = 'Choose a larger package or contact support.';
            return;
        }
        if (!plan || !seats.validity.valid) {
            total.textContent = breakdown ? '—' : 'Choose a plan and a valid number of seats.';
            if (breakdown) breakdown.textContent = 'Choose a plan and a valid number of seats.';
            return;
        }
        const { planName, unitPrice, currency, duration } = plan.dataset;
        const amount = Number(unitPrice) * (included ? 1 : Number(seats.value));
        const formatted = `${currency} ${amount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        const seatsLabel = Number(seats.value) === 1 ? 'seat' : 'seats';
        if (breakdown) {
            total.textContent = formatted;
            breakdown.textContent = `${planName} · ${seats.value} ${seatsLabel} · ${duration} days`;
        } else {
            total.textContent = `${formatted} for ${seats.value} ${seatsLabel} per ${duration} days.`;
        }
    };
    seats.addEventListener('input', update);
    document.querySelectorAll('input[name="plan_id"]').forEach(input => input.addEventListener('change', update));
    update();
})();
</script>

@if($showCheckout && !$inSupportMode)
    <script defer src="https://secure.helcim.app/helcim-pay/services/start.js"></script>
    <script defer src="{{ asset('js/subscription-payment.js') }}"></script>
@endif

@if(!$showCheckout && isset($requests) && $requests->isNotEmpty())
    <section class="subscription-card">
        <h2>Your recent requests</h2>
        @foreach($requests as $sent)
            <div class="recent-request"><small>{{ $sent->created_at }} UTC · Sent@if(isset($sent->after['duration_days'])) · {{ $sent->after['duration_days'] }} days@endif</small>@if(isset($sent->after['seat_count']))<p>{{ $sent->after['seat_count'] }} users · {{ $sent->after['currency'] ?? '' }} {{ $sent->after['total_price'] ?? '' }} total requested</p>@endif<p>{{ $sent->reason }}</p></div>
        @endforeach
    </section>
@endif
