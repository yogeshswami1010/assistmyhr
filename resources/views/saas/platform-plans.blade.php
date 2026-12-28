@extends('saas.platform-layout')
@section('hide-ra-page-header', 'true')
@push('head-script')
@include('saas.platform-directory-styles')
<style>
.platform-content .plans-toolbar { margin-bottom:16px; }
.platform-content .plans-toolbar button { margin:0; }
.platform-content .plans-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr)); gap:16px; }
.platform-content .plan-card { display:flex; flex-direction:column; margin:0; min-width:0; border-color:#dfe5ee; }
.platform-content .plan-card h2 { font-size:18px; margin:0; overflow-wrap:anywhere; }
.platform-content .plan-status { display:flex; flex-wrap:wrap; gap:6px; margin:12px 0; }
.platform-content .plan-price { margin:0; font-size:28px; line-height:1.25; font-weight:750; overflow-wrap:anywhere; }
.platform-content .plan-price small { font-size:12px; color:#475569; }
.platform-content .plan-features { flex:1; list-style:none; padding:0; margin:0; border-top:1px solid #e2e8f0; }
.platform-content .plan-features li { display:flex; justify-content:space-between; gap:12px; padding:8px 0; color:#475569; font-size:12px; }
.platform-content .plan-features strong { color:#17233b; text-align:right; }
.platform-content .plan-actions { display:flex; flex-wrap:wrap; gap:8px 12px; align-items:center; padding-top:12px; }
.platform-content .plan-actions button { margin:0; }
.platform-content .plan-actions .plan-delete { background:transparent; color:#a12c37; padding-inline:8px; }
.platform-content .plan-actions .plan-delete:hover { background:#fff1f2; }
.platform-content .plan-dialog { position:fixed; inset:0; margin:auto; width:min(700px,calc(100% - 32px)); max-height:90vh; padding:24px; border:1px solid #dfe5ee; border-radius:18px; color:#1a1e2e; overflow:auto; box-shadow:0 25px 80px #10213f30; }
.platform-content .plan-dialog::backdrop { background:#10213f80; }
.platform-content .dialog-header { display:flex; justify-content:space-between; align-items:center; gap:15px; }
.platform-content .dialog-header h2 { font-size:20px; margin:0; }
.platform-content .dialog-header button { margin:0; background:#f1f5f9; color:#475569; padding:8px 12px; }
.platform-content .plan-empty { padding:36px; text-align:center; }
</style>
@endpush
@section('platform-content')
<section class="card platform-directory plans-toolbar" aria-labelledby="plan-catalog-title">
    <div class="platform-directory-header">
        <div class="directory-title">
            <span class="directory-icon" aria-hidden="true"><x-ra-sidebar-icon name="jobs" /></span>
            <div><h2 id="plan-catalog-title">Plan catalog</h2><p>Edits also apply to clients already assigned to the plan.</p></div>
        </div>
        <button type="button" data-plan-open="plan-new">+ Create plan</button>
    </div>
</section>
<div class="plans-grid">
    @forelse($plans as $plan)
        <article class="card plan-card">
            <h2>{{ $plan->name }}</h2>
            <div class="plan-status">
                <span @class(['platform-directory-badge', 'is-positive' => $plan->enabled, 'is-warning' => !$plan->enabled])>{{ $plan->enabled ? 'Enabled' : 'Disabled' }}</span>
                <span class="platform-directory-badge">{{ $plan->public ? 'Public plan' : 'Private plan' }}</span>
            </div>
            <p class="plan-price"><small>{{ $plan->currency }}</small> {{ number_format($plan->price, 2) }}</p>
            <p class="muted">{{ $plan->package() ? 'Per account' : 'Per user' }} for {{ $plan->durationDays() }} days</p>
            <ul class="plan-features">
                <li><span>Team members</span><strong>{{ $plan->package() ? $plan->max_users.' included' : 'Per approved user seat' }}</strong></li>
                @foreach(['max_jobs' => ($plan->package() ? 'Active jobs' : 'Stored jobs'), 'max_candidates' => 'Candidates', 'storage_mb' => 'Storage'] as $field => $label)
                    <li><span>{{ $label }}</span><strong>{{ $plan->$field === null ? 'Unlimited' : number_format($plan->$field).($field === 'storage_mb' ? ' MB' : '') }}</strong></li>
                @endforeach
            </ul>
            <div class="plan-actions">
                <button class="secondary" type="button" data-plan-open="plan-{{ $plan->id }}">Edit plan</button>
                @unless($plan->package())
                <form method="post" action="{{ route('superadmin.plans.destroy', $plan) }}" onsubmit="return confirm('Delete this plan? Plans assigned to clients or trials cannot be deleted.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="plan-delete">Delete plan</button>
                </form>
                @endunless
            </div>
        </article>
    @empty
        <div class="card plan-empty"><h2>No plans yet</h2></div>
    @endforelse
</div>

@foreach($plans as $plan)
    <dialog class="plan-dialog" id="plan-{{ $plan->id }}" aria-labelledby="plan-title-{{ $plan->id }}">
        <div class="dialog-header"><h2 id="plan-title-{{ $plan->id }}">Edit {{ $plan->name }}</h2><button type="button" data-plan-close aria-label="Close plan editor">&times;</button></div>
        <form method="post" action="{{ route('superadmin.plans.update', $plan) }}">@include('saas.plan-form', ['plan' => $plan])</form>
    </dialog>
@endforeach
<dialog class="plan-dialog" id="plan-new" aria-labelledby="plan-title-new">
    <div class="dialog-header"><h2 id="plan-title-new">Create plan</h2><button type="button" data-plan-close aria-label="Close plan editor">&times;</button></div>
    <form method="post" action="{{ route('superadmin.plans.store') }}">@include('saas.plan-form', ['plan' => null])</form>
</dialog>
@endsection
@push('footer-script')
<script>
document.querySelectorAll('[data-plan-open]').forEach(button=>button.addEventListener('click',()=>document.getElementById(button.dataset.planOpen)?.showModal()));
document.querySelectorAll('[data-plan-close]').forEach(button=>button.addEventListener('click',()=>button.closest('dialog').close()));
@if($errors->any() && old('_plan_editor'))
const editor = document.getElementById('plan-' + @json(old('_plan_editor'))); if(editor) editor.showModal();
@endif
</script>
@endpush