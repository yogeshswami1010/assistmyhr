@extends('layouts.marketing-register')
@section('title', 'Start your free trial | AssistMyHR')
@section('content')
    @php($selectedWorkspaceCategory = \App\Saas\Tenant::normalizeWorkspaceCategory(old('workspace_category', $workspaceCategory)))
    <form method="post" action="{{ route('register') }}">
        @csrf
        @if($googleProfile)
            <p class="workspace-hint">Google account selected. Enter your company details and choose a password to finish registration.</p>
        @endif
        <div class="registration-fields">
            <div class="workspace-field">
                <label for="company_name">Company name</label>
                <div class="workspace-input">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 21h18M5 21V3h10v18m0-13h4v13M9 7h2M9 11h2M9 15h2"/></svg>
                    <input id="company_name" name="company_name" value="{{ old('company_name') }}" placeholder="Your company"
                        required maxlength="150" autocomplete="organization" @error('company_name') aria-invalid="true" aria-describedby="company-name-error" @enderror>
                </div>
                @error('company_name')<p class="field-error" id="company-name-error">{{ $message }}</p>@enderror
            </div>
            <div class="workspace-field">
                <label for="workspace_category">Team type</label>
                <select id="workspace_category" name="workspace_category" required @error('workspace_category') aria-invalid="true" aria-describedby="workspace-category-error" @enderror>
                    <option value="">Select team type</option>
                    @foreach($workspaceCategories as $value => $label)
                        <option value="{{ $value }}" @selected($selectedWorkspaceCategory === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('workspace_category')<p class="field-error" id="workspace-category-error">{{ $message }}</p>@enderror
            </div>
            <div class="workspace-field">
                <label for="name">Your name</label>
                <div class="workspace-input">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2"/></svg>
                    <input id="name" name="name" value="{{ old('name', $googleProfile['name'] ?? null) }}" placeholder="Full name"
                        required maxlength="150" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                </div>
                @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
            </div>
            <div class="workspace-field">
                <label for="email">Email address</label>
                <div class="workspace-input">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/></svg>
                    <input id="email" name="email" type="email" value="{{ $googleProfile['email'] ?? old('email') }}" placeholder="you@company.com"
                        @readonly($googleProfile) required maxlength="254" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                </div>
                @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
            </div>
            <div class="workspace-field">
                <label for="password">Password</label>
                <div class="workspace-input">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 5v1"/></svg>
                    <input id="password" name="password" type="password" placeholder="Password" required minlength="8" maxlength="200"
                        autocomplete="new-password" aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
                    <button type="button" class="password-toggle" data-password-target="password" aria-controls="password" aria-pressed="false" aria-label="Show password">
                        <svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m3 3 18 18"/></svg>
                    </button>
                </div>
                @error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror
            </div>
            <div class="workspace-field">
                <label for="password_confirmation">Confirm password</label>
                <div class="workspace-input">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 5v1"/></svg>
                    <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Repeat password"
                        required minlength="8" maxlength="200" autocomplete="new-password" @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror>
                    <button type="button" class="password-toggle" data-password-target="password_confirmation" aria-controls="password_confirmation" aria-pressed="false" aria-label="Show password confirmation">
                        <svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m3 3 18 18"/></svg>
                    </button>
                </div>
                @error('password_confirmation')<p class="field-error" id="password_confirmation-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="workspace-hint">
            <p id="password-hint">Use at least 8 characters and a special character such as !, @ or #.</p>
            <div class="password-meter" role="meter" aria-label="Password requirements" aria-valuemin="0" aria-valuemax="2" aria-valuenow="0">
                <span id="password-strength-bar"></span>
            </div>
            <p id="password-strength" aria-live="polite"></p>
        </div>
        <div class="privacy-consent">
            <label for="privacy_policy">
                <input id="privacy_policy" name="privacy_policy" type="checkbox" value="1" required @checked(old('privacy_policy'))
                    @error('privacy_policy') aria-invalid="true" aria-describedby="privacy-policy-error" @enderror>
                <span>I have read and agree to the <a href="{{ url('/privacy-policy') }}" target="_blank" rel="noopener">Privacy Policy<span class="privacy-link-note"> (opens in a new tab)</span></a>.</span>
            </label>
            @error('privacy_policy')<p class="field-error" id="privacy-policy-error">{{ $message }}</p>@enderror
        </div>
        <button class="workspace-submit" type="submit">
            Create workspace
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
        </button>
        <p class="workspace-signup">Already have a workspace? <a href="{{ tenant_route('login') }}">Sign in</a></p>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('password');
    const meter = document.querySelector('.password-meter');
    const feedback = document.getElementById('password-strength');

    function updateRequirements() {
        const value = input.value;
        const special = /[^\p{L}\p{N}\s]/u.test(value);
        const longEnough = value.length >= input.minLength;
        input.setCustomValidity(value && !special ? 'Include at least one special character, such as !, @ or #.' : '');
        meter.setAttribute('aria-valuenow', Number(longEnough) + Number(special));
        feedback.textContent = !value ? '' : !longEnough ? 'Use at least 8 characters.'
            : !special ? 'Add a special character.' : 'Password requirements met.';
    }

    input.addEventListener('input', updateRequirements);
    updateRequirements();
    document.querySelectorAll('[data-password-target]').forEach(button => {
        const field = document.getElementById(button.dataset.passwordTarget);
        const label = field === input ? 'password' : 'password confirmation';
        button.addEventListener('click', () => {
            const show = field.type === 'password';
            field.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', (show ? 'Hide ' : 'Show ') + label);
            button.setAttribute('aria-pressed', String(show));
        });
    });
})();
</script>
@endpush
