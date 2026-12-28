@csrf @if($plan?->exists) @method('PUT') @endif
@php($restorePlanInput = old('_plan_editor') === (string) ($plan?->id ?? 'new'))
<input type="hidden" name="_plan_editor" value="{{ $plan?->id ?? 'new' }}">
<p class="muted">Duration applies to new activations and renewals. Existing expiry dates stay unchanged. The 3-user limit applies only during trials; active accounts are limited to their approved user seats.</p>
@if($plan?->package())
<p>CAD per account. Billing duration is fixed. Limits apply to both monthly and annual billing. Included users apply on new purchases and plan changes.</p>
@endif
<div class="fields">
@if($plan?->package())
<div><label class="bs-set-lbl">Included users<input class="bs-f-input" name="max_users" type="number" min="1" required value="{{ $restorePlanInput ? old('max_users') : $plan->max_users }}"></label></div>
@endif
@foreach(['name'=>['Name','text',$plan?->name],'duration_days'=>['Subscription duration (days)','number',$plan?->durationDays() ?? 30],'price'=>['Price per subscription duration','number',$plan?->price ?? 0],'currency'=>['Currency','text',$plan?->currency ?? 'INR'],'max_jobs'=>[$plan?->package() ? 'Active jobs' : 'Stored jobs','number',$plan?->max_jobs],'max_candidates'=>['Candidates','number',$plan?->max_candidates],'storage_mb'=>['Local storage (MB)','number',$plan?->storage_mb]] as $field=>[$label,$type,$value])
<div><label class="bs-set-lbl" for="{{ $field }}-{{ $plan?->id ?? 'new' }}">{{ $label }}</label><input class="bs-f-input" id="{{ $field }}-{{ $plan?->id ?? 'new' }}" name="{{ $field }}" type="{{ $type }}" @readonly($plan?->package() && in_array($field, ['currency', 'duration_days'])) value="{{ $restorePlanInput ? old($field,$value) : $value }}" @if(in_array($field,['name','slug','price','currency','duration_days'])) required @endif @if($type==='number') min="{{ $field==='price' ? 0 : 1 }}" step="{{ $field==='price' ? '0.01' : '1' }}" @endif @if($field==='name') maxlength="100" @elseif($field==='slug') pattern="[a-z0-9-]+" maxlength="50" @elseif($field==='currency') pattern="[A-Z]{3}" maxlength="3" @elseif(str_starts_with($field,'max_') || $field==='storage_mb') placeholder="Blank = unlimited" @endif></div>
@endforeach
@foreach(['enabled'=>'Available for assignment','public'=>'Show publicly'] as $field=>$label)
@php($selected = $restorePlanInput ? old($field) : ($plan ? (int) $plan->$field : 1))
<div><label class="bs-set-lbl" for="{{ $field }}-{{ $plan?->id ?? 'new' }}">{{ $label }}</label><select class="bs-f-sel" id="{{ $field }}-{{ $plan?->id ?? 'new' }}" name="{{ $field }}"><option value="1" @selected((string)$selected==='1')>{{ $field==='enabled' ? 'Enabled' : 'Yes' }}</option><option value="0" @selected((string)$selected==='0')>{{ $field==='enabled' ? 'Disabled' : 'No' }}</option></select></div>
@endforeach
</div><button type="submit">{{ $plan ? 'Save changes' : 'Create plan' }}</button>
